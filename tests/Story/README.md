# リンクのストーリー

書き方は BEAR.DevTools の [Story Testing](https://bearsunday.github.io/BEAR.DevTools/story-testing) を見る。ここには BeMart の決まりだけを書く。

- 行は辿る人の provider に足し、`'notes' => ['role' => ...]` に役割を書く。テストは `StoryModule::CUSTOMER_OF_ROLE` の顧客としてログインする。`forGuests()` の行は `HtmlStoryTest` も HTML のリンクとフォームで辿る。
- リンクの query は `http_build_query()` で作り、Fake の fixture の ID は `Stories` の定数で書く。
- 作ったものを読み戻す行は `persisted()` に書く。MySQL が要り、golden は作らない。
- 行を足したら `composer story:accept` で golden にし、`composer story:flows` で `docs/` を作り直す。
