#!/usr/bin/env php
<?php

declare(strict_types=1);

use MyVendor\BeMart\Tests\Story\StoryCoverage;

require dirname(__DIR__) . '/vendor/autoload.php';

$coverage = StoryCoverage::forRepository();

if (in_array('--write', $argv, true)) {
    $coverage->writeLinkedStories();
    $coverage->writeStoryDocs();
    $coverage->writeFlowsMarkdown();
    echo StoryCoverage::FLOWS_MARKDOWN . ', ' . StoryCoverage::STORY_DOCS . ' and the diagram links in ' . StoryCoverage::STORIES . " written.\n";
    exit(0);
}

if (in_array('--pages', $argv, true)) {
    $coverage->writePublishedStoryDocs();
    echo StoryCoverage::STORY_DOCS . " written with the logs of the story tests, for GitHub Pages. Do not commit it.\n";
    exit(0);
}

if (! in_array('--check', $argv, true)) {
    $endToEnd = $coverage->endToEnd();
    echo sprintf("User stories walked from their start state to their goal state by a row: %d of %d\n", count(array_filter($endToEnd)), count($endToEnd));
    foreach ($coverage->flowCoverage() as $flow => $transitions) {
        $followed = count($transitions['followed']);
        $walked = $endToEnd[$flow] ?? null;
        echo sprintf(
            "  %s: %s. %d of %d transitions followed. Not followed: %s\n",
            $flow,
            $walked === null ? 'no story' : ($walked === [] ? 'not end to end' : 'end to end by ' . implode(' | ', $walked)),
            $followed,
            $followed + count($transitions['unfollowed']),
            implode(' ', $transitions['unfollowed']) ?: '-',
        );
    }

    $withoutFlow = $coverage->followedWithoutFlow();
    echo sprintf("Followed only by a row that declares no story (%d): %s\n", count($withoutFlow), implode(' ', $withoutFlow));
}

$messages = [
    'unknown' => 'a story follows it but it is not a transition in alps.json',
    'flow' => 'the story tag a row declares does not match alps.json',
    'golden' => 'a golden is missing, two rows write the same one, its file name is not NFC, or no row records it',
];
$failed = false;
foreach (array_filter($coverage->drift()) as $kind => $items) {
    fwrite(STDERR, sprintf("%s: %s\n", $messages[$kind], implode('; ', $items)));
    $failed = true;
}

$unwalked = $coverage->pendingMismatch();
if ($unwalked !== []) {
    fwrite(STDERR, sprintf("the stories walked end to end and the pending marks of the stories disagree: %s\n", implode('; ', $unwalked)));
    $failed = true;
}

$vocabulary = $coverage->vocabularyMismatch();
if ($vocabulary !== []) {
    fwrite(STDERR, sprintf("the tag vocabulary and alps.json disagree: %s\n", implode('; ', $vocabulary)));
    $failed = true;
}

if (! $coverage->isFlowsMarkdownCurrent()) {
    fwrite(STDERR, StoryCoverage::FLOWS_MARKDOWN . " is stale. Run `composer story:flows`.\n");
    $failed = true;
}

if (! $coverage->isStoryDocsCurrent()) {
    fwrite(STDERR, StoryCoverage::STORY_DOCS . " is stale. Run `composer story:flows`.\n");
    $failed = true;
}

if (! $coverage->isLinkedStoriesCurrent()) {
    fwrite(STDERR, 'The diagram links in ' . StoryCoverage::STORIES . " are missing or stale. Run `composer story:flows`.\n");
    $failed = true;
}

exit($failed ? 1 : 0);
