# リンクのストーリー

書き方は BEAR.DevTools の [Story Testing](https://bearsunday.github.io/BEAR.DevTools/story-testing) を見る。ここには BeMart の決まりだけを書く。

- 行は辿る人の provider に足し、`'notes' => ['role' => ...]` に役割を書く。テストは `StoryModule::CUSTOMER_OF_ROLE` の顧客としてログインする。`forGuests()`・`forMembers()`・`forBuyers()` の行は `HtmlStoryTest` も HTML のリンクとフォームで辿り、その画面が公開する Story Docs の Screen Log になる（`.github/workflows/pages.yml` が作り、`composer story:docs` で作り直す `docs/stories` には入らない）。HTML の応答には JSON の body がないので、`body` は比べない。
- golden は `ResourceStoryTest` が Fake の fixture（`be/var/fake`）で記録し、DB は使わない。
- 作ったものを読み戻す行は `persisted()` に書く。MySQL が要り、golden は作らない。
- 行を足したら `composer story:accept` で golden にし、`composer story:docs` で `docs/stories` を作り直す。
