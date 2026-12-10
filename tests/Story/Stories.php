<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Resource\Exception\LinkException;
use BEAR\Resource\Exception\LinkRelException;
use BEAR\Resource\Exception\ParameterException;
use Throwable;

/**
 * Stories a client follows from one URI, each named by what it shows.
 *
 * `flow` is the `flow-*` user story of tags.html the row walks (a list when it walks several), and `alps`, which
 * `composer story:flows` writes, is the diagram URL of those flows. A link query is percent-encoded, as
 * LinkType::listFromUri() reads it.
 *
 * @psalm-type Story = array{uri: string, code: int, path: string, body: array<string, mixed>, flow?: string|list<string>, alps?: string}
 * @psalm-type Refusal = array{uri: string, exception: class-string<Throwable>, flow?: string|list<string>, alps?: string}
 * @psalm-type Upload = array{uri: string, query: array<string, string>, file: string, code: int, path: string, flow: string|list<string>, alps?: string}
 */
final class Stories
{
    /** @return array<string, Story> */
    public static function forGuests(): array
    {
        return [
            '問い合わせに受付番号が返る' => [
                'uri' => 'page://self/#link=self:goContactForm,self:doSubmitContact?contactName01=%E5%B1%B1%E7%94%B0&contactName02=%E5%A4%AA%E9%83%8E&contactEmail=yamada%40example.com&contactContents=A%20story%20asks%20a%20question.&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/contact/complete',
                'body' => [],
                'flow' => 'flow-customer-inquiry',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title&title=%E5%95%8F%E3%81%84%E5%90%88%E3%82%8F%E3%81%9B%E3%81%AB%E5%8F%97%E4%BB%98%E7%95%AA%E5%8F%B7%E3%81%8C%E8%BF%94%E3%82%8B',
            ],
            '断られた問い合わせで遷移が止まる' => [
                'uri' => 'page://self/#link=self:goContactForm,self:doSubmitContact?contactEmail=not-an-email&mode=contact&contactName01=%E5%B1%B1%E7%94%B0&contactName02=%E5%A4%AA%E9%83%8E&contactContents=A%20story%20asks%20a%20question.&csrfToken=fake-csrf-token-bemart-2026,self:goTop',
                'code' => 400,
                'path' => '/contact',
                'body' => [],
                'flow' => 'flow-customer-inquiry',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title&title=%E6%96%AD%E3%82%89%E3%82%8C%E3%81%9F%E5%95%8F%E3%81%84%E5%90%88%E3%82%8F%E3%81%9B%E3%81%A7%E9%81%B7%E7%A7%BB%E3%81%8C%E6%AD%A2%E3%81%BE%E3%82%8B',
            ],
            '客がカートに商品を入れ、非会員として注文手続きへ進む' => [
                'uri' => 'page://self/cart#link=self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026,self:goCheckoutEntry,self:goShoppingNonMember',
                'code' => 200,
                'path' => '/shopping/non-member',
                'body' => [],
                'flow' => 'flow-customer-guest-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title&title=%E5%AE%A2%E3%81%8C%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E5%95%86%E5%93%81%E3%82%92%E5%85%A5%E3%82%8C%E3%80%81%E9%9D%9E%E4%BC%9A%E5%93%A1%E3%81%A8%E3%81%97%E3%81%A6%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '客が一覧で商品を見つけてカートに入れる' => [
                'uri' => 'page://self/#link=self:goProductList?nameKeyword=sample,self:goProduct?productCode=sample-001,self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => ['flow-customer-find-product', 'flow-customer-guest-purchase'],
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product,flow-customer-guest-purchase&tagOnly=1&label=title&title=%E5%AE%A2%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%A7%E5%95%86%E5%93%81%E3%82%92%E8%A6%8B%E3%81%A4%E3%81%91%E3%81%A6%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E5%85%A5%E3%82%8C%E3%82%8B',
            ],
            'どのヘルプページからもトップに戻る' => [
                'uri' => 'page://self/#link=self:goHelpAbout,self:goTop,self:goHelpGuide,self:goTop,self:goHelpAgreement,self:goTop,self:goHelpPrivacy,self:goTop,self:goHelpTradeLaw',
                'code' => 200,
                'path' => '/help/trade-law',
                'body' => [],
            ],
            '会員登録確認からトップに戻り、ログインへ進む' => [
                'uri' => 'page://self/entry#link=self:goCustomerRegistrationConfirm,self:goTop,self:goLogin',
                'code' => 200,
                'path' => '/login',
                'body' => [],
                'flow' => 'flow-customer-register',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E7%A2%BA%E8%AA%8D%E3%81%8B%E3%82%89%E3%83%88%E3%83%83%E3%83%97%E3%81%AB%E6%88%BB%E3%82%8A%E3%80%81%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            'ログイン画面から会員登録フォームへ進む' => [
                'uri' => 'page://self/login#link=self:goCustomerRegistration',
                'code' => 200,
                'path' => '/entry',
                'body' => [],
                'flow' => 'flow-customer-register',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            'ログイン画面からパスワードの再発行を依頼する' => [
                'uri' => 'page://self/login#link=self:doRequestPasswordReset?email=alice%40example.com&csrfToken=fake-csrf-token-bemart-2026,self:goLogin',
                'code' => 200,
                'path' => '/login',
                'body' => [],
                'flow' => 'flow-customer-reset-password',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reset-password&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%83%91%E3%82%B9%E3%83%AF%E3%83%BC%E3%83%89%E3%81%AE%E5%86%8D%E7%99%BA%E8%A1%8C%E3%82%92%E4%BE%9D%E9%A0%BC%E3%81%99%E3%82%8B',
            ],
            '商品詳細から一覧に戻り、カートへ進む' => [
                'uri' => 'page://self/products#link=self:goProduct?productCode=sample-001,self:goProductList,self:goCart',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => 'flow-customer-find-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E8%A9%B3%E7%B4%B0%E3%81%8B%E3%82%89%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8A%E3%80%81%E3%82%AB%E3%83%BC%E3%83%88%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '注文手続きのログインから会員登録フォームへ進む' => [
                'uri' => 'page://self/shopping/login#link=self:goCustomerRegistration',
                'code' => 200,
                'path' => '/entry',
                'body' => [],
                'flow' => 'flow-customer-register',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%AE%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            'お届け先の画面どうしを行き来する' => [
                'uri' => 'page://self/shopping/shipping#link=self:goShoppingShippingEdit,self:goShoppingShipping,self:goShoppingShippingMultiple',
                'code' => 200,
                'path' => '/shopping/shipping-multiple',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%A9%E3%81%86%E3%81%97%E3%82%92%E8%A1%8C%E3%81%8D%E6%9D%A5%E3%81%99%E3%82%8B',
            ],
            '複数お届け先の編集から一覧に戻る' => [
                'uri' => 'page://self/shopping/shipping-multiple-edit#link=self:goShoppingShippingMultiple',
                'code' => 200,
                'path' => '/shopping/shipping-multiple',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E7%B7%A8%E9%9B%86%E3%81%8B%E3%82%89%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
            '複数お届け先から新しいお届け先を追加し、複数お届け先に戻る' => [
                'uri' => 'page://self/shopping/shipping-multiple#link=self:goShoppingShippingMultipleEdit,self:doAddMultipleShippingAddress?name01=%E5%B1%B1%E7%94%B0&name02=%E8%8A%B1%E5%AD%90&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&phoneNumber=0312345678&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/shopping/shipping-multiple',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%8B%E3%82%89%E6%96%B0%E3%81%97%E3%81%84%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%97%E3%80%81%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
            '購入エラーからカートに戻る' => [
                'uri' => 'page://self/shopping/error#link=self:goCart',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
            ],
            '購入完了からトップに戻り、カートへ進む' => [
                'uri' => 'page://self/shopping/complete#link=self:goTop,self:goCart',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
            ],
            '購入完了からカートに戻る' => [
                'uri' => 'page://self/shopping/complete#link=self:goCart',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
            ],
            'お届け先の変更からお届け先の選択に戻る' => [
                'uri' => 'page://self/shopping/shipping-edit#link=self:goShoppingShipping',
                'code' => 200,
                'path' => '/shopping/shipping',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E5%A4%89%E6%9B%B4%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E9%81%B8%E6%8A%9E%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
        ];
    }

    /** @return array<string, Story> */
    public static function forAdmins(): array
    {
        return [
            '更新した商品が表示される' => [
                'uri' => 'page://self/admin/product?productCode=admin-active-001#link=self:doUpdateProduct?productCode=admin-active-001&productName=Story%20Product&price02=1500&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product',
                'body' => ['productCode' => 'admin-active-001'],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E6%9B%B4%E6%96%B0%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%81%8C%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '削除した商品が一覧から消える' => [
                'uri' => 'page://self/admin/product?productCode=admin-active-001#link=self:doDeleteProduct?productCode=admin-active-001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
            ],
            'リンクのクエリで href テンプレートが埋まる' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:goClassCategoryList?classNameId=cn-color',
                'code' => 200,
                'path' => '/admin/class-category/class-category-list',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%AE%E3%82%AF%E3%82%A8%E3%83%AA%E3%81%A7%20href%20%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8C%E5%9F%8B%E3%81%BE%E3%82%8B',
            ],
            'new リンクで規格一覧の横に規格分類一覧が並ぶ' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=new:goClassCategoryList?classNameId=cn-color',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => ['goClassCategoryList.classNameId' => 'cn-color', 'goClassCategoryList.count' => 2],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=new%20%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%A7%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%81%AE%E6%A8%AA%E3%81%AB%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%81%8C%E4%B8%A6%E3%81%B6',
            ],
            '支払方法を削除して一覧に戻る' => [
                'uri' => 'page://self/admin/payment/payment?paymentId=pay-cod#link=self:doDeletePayment?paymentId=pay-cod&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/payment/payment-list',
                'body' => [],
            ],
            '更新した支払方法がもう一度表示される' => [
                'uri' => 'page://self/admin/payment/payment?paymentId=pay-cod#link=self:doUpdatePayment?paymentId=pay-cod&paymentMethodName=Story%20Pay&charge=100&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/payment/payment',
                'body' => ['paymentId' => 'pay-cod'],
            ],
            '削除した配送方法が一覧から消える' => [
                'uri' => 'page://self/admin/delivery/delivery-list#link=self:doDeleteDelivery?deliveryId=del-yamato&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/delivery/delivery-list',
                'body' => [],
            ],
            '一覧からページを更新する' => [
                'uri' => 'page://self/admin/page/page-list#link=self:doUpdatePage?pageId=pg-company&pageName=Story%20Page&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/page/page',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%9A%E3%83%BC%E3%82%B8%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            'レイアウト一覧からレイアウトを開いて更新する' => [
                'uri' => 'page://self/admin/layout/layout-list#link=self:goLayout?layoutId=lo-pc-default,self:doUpdateLayout?layoutId=lo-pc-default&name=Story%20Layout&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/layout/layout-list',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E3%82%92%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            'GET の連鎖でレイアウト一覧を回って戻る' => [
                'uri' => 'page://self/admin/layout/layout-list#link=self:goLayout?layoutId=lo-pc-default,self:goLayoutList,self:goLayout?layoutId=lo-pc-default',
                'code' => 200,
                'path' => '/admin/layout/layout',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=GET%20%E3%81%AE%E9%80%A3%E9%8E%96%E3%81%A7%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E4%B8%80%E8%A6%A7%E3%82%92%E5%9B%9E%E3%81%A3%E3%81%A6%E6%88%BB%E3%82%8B',
            ],
            '存在しない支払方法で遷移が止まる' => [
                'uri' => 'page://self/admin/payment/payment-list#link=self:goPayment?paymentId=nope,self:doDeletePayment?paymentId=pay-cod&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 404,
                'path' => '/admin/payment/payment',
                'body' => [],
            ],
            'ステータスの一括変更ですべての商品コードを送る' => [
                'uri' => 'page://self/admin/product-list#link=self:doBulkUpdateProductStatus?productStatus=2&csrfToken=fake-csrf-token-bemart-2026&productCodes%5B0%5D=admin-active-001&productCodes%5B1%5D=admin-withdrawn-001',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E3%82%B9%E3%83%86%E3%83%BC%E3%82%BF%E3%82%B9%E3%81%AE%E4%B8%80%E6%8B%AC%E5%A4%89%E6%9B%B4%E3%81%A7%E3%81%99%E3%81%B9%E3%81%A6%E3%81%AE%E5%95%86%E5%93%81%E3%82%B3%E3%83%BC%E3%83%89%E3%82%92%E9%80%81%E3%82%8B',
            ],
            '商品一覧から商品を開いて更新する' => [
                'uri' => 'page://self/admin/product-list#link=self:goProduct?productCode=admin-active-001,self:doUpdateProduct?productCode=admin-active-001&productName=Story%20Product&price02=1500&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product',
                'body' => ['productCode' => 'admin-active-001'],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E3%82%92%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '新着情報を一覧から開いて更新する' => [
                'uri' => 'page://self/admin/news/news-list#link=self:goNews?newsId=nw-welcome,self:doUpdateNews?newsTitle=Story%20News&publishDate=2027-03-02%2000%3A00%3A00&newsDescription=Updated%20by%20a%20story.&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/news/news',
                'body' => ['newsId' => 'nw-welcome'],
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '一覧から開いた新着情報を削除する' => [
                'uri' => 'page://self/admin/news/news-list#link=self:goNews?newsId=nw-welcome,self:doDeleteNews?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/news/news-list',
                'body' => [],
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%9F%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%82%92%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B',
            ],
            'ページを一覧から開き、また一覧を表示する' => [
                'uri' => 'page://self/admin/page/page-list#link=self:goPage?pageId=pg-company,self:goPageList',
                'code' => 200,
                'path' => '/admin/page/page-list',
                'body' => [],
            ],
            '削除したページが一覧から消える' => [
                'uri' => 'page://self/admin/page/page-list#link=self:doDeletePage?pageId=pg-foo&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/page/page-list',
                'body' => [],
            ],
            'ブロックを更新してブロック一覧に戻る' => [
                'uri' => 'page://self/admin/block/block?blockId=bk-user#link=self:doUpdateBlock?blockId=bk-user&blockName=Story%20Block&blockFileName=story_block&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/block/block-list',
                'body' => [],
            ],
            '削除したブロックが一覧から消える' => [
                'uri' => 'page://self/admin/block/block?blockId=bk-user#link=self:doDeleteBlock?blockId=bk-user&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/block/block-list',
                'body' => [],
            ],
            '特定商取引法を更新する' => [
                'uri' => 'page://self/admin/trade-law#link=self:doUpdateTradeLaw?tradeLawBody=%E8%B2%A9%E5%A3%B2%E6%A5%AD%E8%80%85%3A%20Story%20Company%0A%E6%89%80%E5%9C%A8%E5%9C%B0%3A%20Story%20City%0A%E9%80%A3%E7%B5%A1%E5%85%88%3A%2003-1234-5678&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/trade-law',
                'body' => [],
            ],
            'ページを更新し、ブロックとレイアウトの一覧へ進む' => [
                'uri' => 'page://self/admin/page/page-list#link=self:doUpdatePage?pageId=pg-company&pageName=Story%20Page&csrfToken=fake-csrf-token-bemart-2026,self:goBlockList,self:goLayoutList',
                'code' => 200,
                'path' => '/admin/layout/layout-list',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E3%83%9A%E3%83%BC%E3%82%B8%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%81%A8%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E3%81%AE%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '基本情報を更新し、もう一度表示する' => [
                'uri' => 'page://self/admin/base-info#link=self:doUpdateBaseInfo?shopName=Story%20Shop&shopKana=%E3%82%B9%E3%83%88%E3%83%BC%E3%83%AA%E3%83%BC%E3%82%B7%E3%83%A7%E3%83%83%E3%83%97&shopNameEng=Story%20Shop&companyName=Story%20Company&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=1-1&phoneNumber=0312345678&businessHour=10%3A00-18%3A00&shopEmail01=shop%40example.com&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/base-info',
                'body' => ['shopName' => 'Story Shop'],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E5%9F%BA%E6%9C%AC%E6%83%85%E5%A0%B1%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E3%82%82%E3%81%86%E4%B8%80%E5%BA%A6%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B',
            ],
            '基本情報から一覧を経て支払方法へ進む' => [
                'uri' => 'page://self/admin/base-info#link=self:goPaymentList,self:goPayment?paymentId=pay-cod',
                'code' => 200,
                'path' => '/admin/payment/payment',
                'body' => ['paymentId' => 'pay-cod'],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E5%9F%BA%E6%9C%AC%E6%83%85%E5%A0%B1%E3%81%8B%E3%82%89%E4%B8%80%E8%A6%A7%E3%82%92%E7%B5%8C%E3%81%A6%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '一覧から開いた配送方法を更新する' => [
                'uri' => 'page://self/admin/delivery/delivery-list#link=self:goDelivery?deliveryId=del-yamato,self:doUpdateDelivery?deliveryId=del-yamato&deliveryName=Story%20Delivery&visible=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/delivery/delivery',
                'body' => ['deliveryId' => 'del-yamato'],
            ],
            '削除した税率が一覧から消える' => [
                'uri' => 'page://self/admin/tax-rule/tax-rule-list#link=self:doDeleteTaxRule?taxRuleId=tax-8&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/tax-rule/tax-rule-list',
                'body' => [],
            ],
            '営業日カレンダーに休日を追加する' => [
                'uri' => 'page://self/admin/calendar#link=self:doCreateCalendarHoliday?operation=create&title=Story%20Holiday&holiday=2027-02-11&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/calendar',
                'body' => [],
            ],
            '営業日カレンダーの休日を更新する' => [
                'uri' => 'page://self/admin/calendar#link=self:doUpdateCalendar?operation=update&calendarId=1&title=Story%20Holiday&holiday=2027-02-12&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/calendar',
                'body' => [],
            ],
            '営業日カレンダーから休日を削除する' => [
                'uri' => 'page://self/admin/calendar#link=self:doDeleteCalendarHoliday?calendarId=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/calendar',
                'body' => [],
            ],
            '基本情報を更新し、支払方法、配送方法、税率の一覧へ進む' => [
                'uri' => 'page://self/admin/base-info#link=self:doUpdateBaseInfo?shopName=Story%20Shop&shopKana=%E3%82%B9%E3%83%88%E3%83%BC%E3%83%AA%E3%83%BC%E3%82%B7%E3%83%A7%E3%83%83%E3%83%97&shopNameEng=Story%20Shop&companyName=Story%20Company&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=1-1&phoneNumber=0312345678&businessHour=10%3A00-18%3A00&shopEmail01=shop%40example.com&shopEmail02=shop%40example.com&shopEmail03=shop%40example.com&shopEmail04=shop%40example.com&csrfToken=fake-csrf-token-bemart-2026,self:goPaymentList,self:goDeliveryList,self:goTaxRuleList',
                'code' => 200,
                'path' => '/admin/tax-rule/tax-rule-list',
                'body' => [],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E5%9F%BA%E6%9C%AC%E6%83%85%E5%A0%B1%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%80%81%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%80%81%E7%A8%8E%E7%8E%87%E3%81%AE%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '一覧から規格を更新する' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:doUpdateClassName?classNameId=cn-color&classNameLabel=Story%20Color&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
            ],
            '削除した規格が一覧から消える' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:doDeleteClassName?classNameId=cn-color&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
            ],
            '規格分類一覧を開き、また規格一覧を表示する' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:goClassCategoryList?classNameId=cn-color,self:goClassNameList',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%82%92%E9%96%8B%E3%81%8D%E3%80%81%E3%81%BE%E3%81%9F%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B',
            ],
            '一覧から規格分類を更新する' => [
                'uri' => 'page://self/admin/class-category/class-category-list?classNameId=cn-color#link=self:doUpdateClassCategory?classCategoryId=cc-red&classCategoryName=Story%20Red&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-category/class-category-list',
                'body' => [],
            ],
            '削除した規格分類が一覧から消える' => [
                'uri' => 'page://self/admin/class-category/class-category-list?classNameId=cn-color#link=self:doDeleteClassCategory?classCategoryId=cc-red&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-category/class-category-list',
                'body' => [],
            ],
            '規格分類一覧から規格一覧に戻る' => [
                'uri' => 'page://self/admin/class-category/class-category-list?classNameId=cn-color#link=self:goClassNameList',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
            ],
            '一覧からカテゴリを開く' => [
                'uri' => 'page://self/admin/category/category-list#link=self:goCategory?categoryId=cat-food',
                'code' => 200,
                'path' => '/admin/category/category',
                'body' => ['categoryId' => 'cat-food'],
            ],
            '一覧から開いたカテゴリを更新する' => [
                'uri' => 'page://self/admin/category/category-list#link=self:goCategory?categoryId=cat-food,self:doUpdateCategory?categoryId=cat-food&categoryName=Story%20Food&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/category/category',
                'body' => ['categoryId' => 'cat-food'],
            ],
            '一覧から開いたカテゴリを削除する' => [
                'uri' => 'page://self/admin/category/category-list#link=self:goCategory?categoryId=cat-food,self:doDeleteCategory?categoryId=cat-food&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/category/category-list',
                'body' => [],
            ],
            'カテゴリをエクスポートする' => [
                'uri' => 'page://self/admin/category/category-list#link=self:goExportCategory',
                'code' => 200,
                'path' => '/admin/category/csv',
                'body' => ['rowCount' => 2],
            ],
            '削除したタグが一覧から消える' => [
                'uri' => 'page://self/admin/tag/tag-list#link=self:doDeleteTag?tagId=tg-new&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/tag/tag-list',
                'body' => [],
            ],
            'メールテンプレートの件名を更新する' => [
                'uri' => 'page://self/admin/mail-template#link=self:doUpdateMailTemplate?mailTemplateId=1&mailSubject=Story%20subject&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/mail-template',
                'body' => [],
            ],
            '削除したメールテンプレートが画面から消える' => [
                'uri' => 'page://self/admin/mail-template#link=self:doDeleteMailTemplate?mailTemplateId=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/mail-template',
                'body' => [],
            ],
            'メールテンプレートから支払方法一覧へ進む' => [
                'uri' => 'page://self/admin/mail-template#link=self:goPaymentList',
                'code' => 200,
                'path' => '/admin/payment/payment-list',
                'body' => [],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E3%83%A1%E3%83%BC%E3%83%AB%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8B%E3%82%89%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '会員を一覧から開き、また一覧を表示する' => [
                'uri' => 'page://self/admin/customer-list#link=self:goCustomer?customerId=0123456789abcdef0123456789abcdef,self:goCustomerList',
                'code' => 200,
                'path' => '/admin/customer-list',
                'body' => [],
                'flow' => 'flow-admin-manage-customer',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%8D%E3%80%81%E3%81%BE%E3%81%9F%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B',
            ],
            '会員の登録情報を更新する' => [
                'uri' => 'page://self/admin/customer?customerId=0123456789abcdef0123456789abcdef#link=self:doUpdateCustomerProfile?customerId=0123456789abcdef0123456789abcdef&email=alice%40example.com&name01=%E6%9B%B4%E6%96%B0&name02=%E9%A1%A7%E5%AE%A2&phoneNumber=0399998888&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/customer',
                'body' => ['customerId' => '0123456789abcdef0123456789abcdef'],
                'flow' => 'flow-admin-manage-customer',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E3%81%AE%E7%99%BB%E9%8C%B2%E6%83%85%E5%A0%B1%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '削除した会員が一覧から消える' => [
                'uri' => 'page://self/admin/customer-list#link=self:doDeleteCustomer?customerId=0123456789abcdef0123456789abcdef&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/customer-list',
                'body' => [],
            ],
            'お届け先の編集から会員一覧に戻る' => [
                'uri' => 'page://self/admin/customer-delivery-edit?customerId=0123456789abcdef0123456789abcdef#link=self:goCustomerList',
                'code' => 200,
                'path' => '/admin/customer-list',
                'body' => [],
            ],
            '受注 CSV から出荷 CSV へ進み、受注一覧に戻る' => [
                'uri' => 'page://self/admin/order/export-order#link=self:goExportShipping,self:goOrderList',
                'code' => 200,
                'path' => '/admin/order-list',
                'body' => [],
                'flow' => 'flow-admin-import-shipping',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%20CSV%20%E3%81%8B%E3%82%89%E5%87%BA%E8%8D%B7%20CSV%20%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%8F%97%E6%B3%A8%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
            '帳票 PDF から受注一覧に戻る' => [
                'uri' => 'page://self/admin/order/order-pdf#link=self:goOrderList',
                'code' => 200,
                'path' => '/admin/order-list',
                'body' => [],
            ],
            '管理者がログインし、2 段階認証を求められる' => [
                'uri' => 'page://self/admin/login#link=self:doAdminLogin?loginId=test-admin&password=local-dev-admin-password&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/two-factor-auth',
                'body' => [],
                'flow' => 'flow-admin-sign-in',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E8%80%85%E3%81%8C%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%97%E3%80%812%20%E6%AE%B5%E9%9A%8E%E8%AA%8D%E8%A8%BC%E3%82%92%E6%B1%82%E3%82%81%E3%82%89%E3%82%8C%E3%82%8B',
            ],
            '管理者がログインし、2 段階認証を確かめて管理画面トップに着く' => [
                'uri' => 'page://self/admin/login#link=self:doAdminLogin?loginId=test-admin&password=local-dev-admin-password&csrfToken=fake-csrf-token-bemart-2026,self:doVerifyTwoFactorAuth?deviceToken=123456&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/index',
                'body' => [],
                'flow' => 'flow-admin-sign-in',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E8%80%85%E3%81%8C%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%97%E3%80%812%20%E6%AE%B5%E9%9A%8E%E8%AA%8D%E8%A8%BC%E3%82%92%E7%A2%BA%E3%81%8B%E3%82%81%E3%81%A6%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%AB%E7%9D%80%E3%81%8F',
            ],
            '2 段階認証を設定し、ログイン履歴からセキュリティ設定を更新する' => [
                'uri' => 'page://self/admin/two-factor-auth-set#link=self:doSetTwoFactorAuth?deviceToken=123456&csrfToken=fake-csrf-token-bemart-2026,self:goLoginHistoryList,self:goSecurity,self:doUpdateSecurity?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/security',
                'body' => [],
                'flow' => 'flow-admin-secure-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=2%20%E6%AE%B5%E9%9A%8E%E8%AA%8D%E8%A8%BC%E3%82%92%E8%A8%AD%E5%AE%9A%E3%81%97%E3%80%81%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%8B%E3%82%89%E3%82%BB%E3%82%AD%E3%83%A5%E3%83%AA%E3%83%86%E3%82%A3%E8%A8%AD%E5%AE%9A%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '管理者が管理画面トップからログアウトする' => [
                'uri' => 'page://self/admin/index#link=self:doAdminLogout?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/login',
                'body' => [],
            ],
            '2 段階認証の画面からログインに戻る' => [
                'uri' => 'page://self/admin/two-factor-auth#link=self:goAdminLogin',
                'code' => 200,
                'path' => '/admin/login',
                'body' => [],
            ],
            '2 段階認証の設定からログインに戻る' => [
                'uri' => 'page://self/admin/two-factor-auth-set#link=self:goAdminLogin',
                'code' => 200,
                'path' => '/admin/login',
                'body' => [],
            ],
            '管理画面トップからメンバー一覧とメンバーへ進む' => [
                'uri' => 'page://self/admin/index#link=self:goMemberList,self:goMember?loginId=shop-owner',
                'code' => 200,
                'path' => '/admin/member',
                'body' => ['loginId' => 'shop-owner'],
            ],
            'メンバーを一覧から開き、また一覧を表示する' => [
                'uri' => 'page://self/admin/member-list#link=self:goMember?loginId=shop-owner,self:goMemberList',
                'code' => 200,
                'path' => '/admin/member-list',
                'body' => [],
            ],
            'メンバー一覧から権限を変える' => [
                'uri' => 'page://self/admin/member-list#link=self:doUpdateAuthorityRole?loginId=shop-owner&authority=0&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/authority-role',
                'body' => ['loginId' => 'shop-owner'],
                'flow' => 'flow-admin-manage-staff',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title&title=%E3%83%A1%E3%83%B3%E3%83%90%E3%83%BC%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%A8%A9%E9%99%90%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B',
            ],
            '一覧からメンバーを更新する' => [
                'uri' => 'page://self/admin/member-list#link=self:doUpdateMember?loginId=shop-owner&name=Story%20Owner&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/member',
                'body' => ['loginId' => 'shop-owner'],
                'flow' => 'flow-admin-manage-staff',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%A1%E3%83%B3%E3%83%90%E3%83%BC%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '一覧からメンバーを削除する' => [
                'uri' => 'page://self/admin/member-list#link=self:doDeleteMember?loginId=shop-owner&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/member',
                'body' => ['loginId' => 'shop-owner'],
            ],
            'ログイン履歴からセキュリティ設定へ進んで更新する' => [
                'uri' => 'page://self/admin/login-history#link=self:goSecurity,self:doUpdateSecurity?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/security',
                'body' => [],
                'flow' => 'flow-admin-secure-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%8B%E3%82%89%E3%82%BB%E3%82%AD%E3%83%A5%E3%83%AA%E3%83%86%E3%82%A3%E8%A8%AD%E5%AE%9A%E3%81%B8%E9%80%B2%E3%82%93%E3%81%A7%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            'メンテナンスモードを有効にする' => [
                'uri' => 'page://self/admin/content/maintenance#link=self:doToggleMaintenance?enabled=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/content/maintenance',
                'body' => [],
                'flow' => 'flow-admin-maintain-site',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%83%A1%E3%83%B3%E3%83%86%E3%83%8A%E3%83%B3%E3%82%B9%E3%83%A2%E3%83%BC%E3%83%89%E3%82%92%E6%9C%89%E5%8A%B9%E3%81%AB%E3%81%99%E3%82%8B',
            ],
            'キャッシュを消す' => [
                'uri' => 'page://self/admin/content/cache#link=self:doClearCache?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/content/cache',
                'body' => [],
                'flow' => 'flow-admin-maintain-site',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%82%AD%E3%83%A3%E3%83%83%E3%82%B7%E3%83%A5%E3%82%92%E6%B6%88%E3%81%99',
            ],
            'キャッシュを消してメンテナンス画面へ進む' => [
                'uri' => 'page://self/admin/content/cache#link=self:doClearCache?csrfToken=fake-csrf-token-bemart-2026,self:goMaintenance',
                'code' => 200,
                'path' => '/admin/content/maintenance',
                'body' => [],
                'flow' => 'flow-admin-maintain-site',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%82%AD%E3%83%A3%E3%83%83%E3%82%B7%E3%83%A5%E3%82%92%E6%B6%88%E3%81%97%E3%81%A6%E3%83%A1%E3%83%B3%E3%83%86%E3%83%8A%E3%83%B3%E3%82%B9%E7%94%BB%E9%9D%A2%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからキャッシュ管理へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goContentCache',
                'code' => 200,
                'path' => '/admin/content/cache',
                'body' => [],
            ],
            '新着情報を一覧から開き、また一覧を表示する' => [
                'uri' => 'page://self/admin/news/news-list#link=self:goNews?newsId=nw-welcome,self:goNewsList',
                'code' => 200,
                'path' => '/admin/news/news-list',
                'body' => [],
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%8D%E3%80%81%E3%81%BE%E3%81%9F%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B',
            ],
            'CSS を更新する' => [
                'uri' => 'page://self/admin/content/css#link=self:doUpdateContentCss?css=body%20%7B%20color%3A%20red%3B%20%7D&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/content/css',
                'body' => [],
            ],
            'JS を更新する' => [
                'uri' => 'page://self/admin/content/js#link=self:doUpdateContentJs?js=console.log%281%29%3B&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/content/js',
                'body' => [],
            ],
            'テンプレートを選び、テンプレート追加画面を開く' => [
                'uri' => 'page://self/admin/template/template-list#link=self:doSelectTemplate?templateId=tp-default-sp&csrfToken=fake-csrf-token-bemart-2026,self:goTemplateInstall',
                'code' => 200,
                'path' => '/admin/template/template-add',
                'body' => [],
                'flow' => 'flow-admin-change-design',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title&title=%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%82%92%E9%81%B8%E3%81%B3%E3%80%81%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E8%BF%BD%E5%8A%A0%E7%94%BB%E9%9D%A2%E3%82%92%E9%96%8B%E3%81%8F',
            ],
            '一覧からテンプレートを削除する' => [
                'uri' => 'page://self/admin/template/template-list#link=self:doDeleteTemplate?templateId=tp-default-sp&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/template/template-list',
                'body' => [],
            ],
            'テンプレート追加からテンプレート一覧に戻る' => [
                'uri' => 'page://self/admin/template/template-add#link=self:goTemplateList',
                'code' => 200,
                'path' => '/admin/template/template-list',
                'body' => [],
            ],
            'マスタデータを選んで更新する' => [
                'uri' => 'page://self/admin/master-data#link=self:doSelectMasterData?masterType=tag&csrfToken=fake-csrf-token-bemart-2026,self:doUpdateMasterData?masterType=tag&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/master-data',
                'body' => [],
            ],
            'エクスポートした CSV から規格をインポートする' => [
                'uri' => 'page://self/admin/class-name/class-name-export#link=self:doImportClassNameCsv?csv=%E8%A6%8F%E6%A0%BC%E5%90%8DID%2C%E8%A6%8F%E6%A0%BC%E5%90%8D%0D%0Acn-color%2CColor%0D%0A&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
            ],
            'エクスポートした CSV から規格分類をインポートする' => [
                'uri' => 'page://self/admin/class-category/class-category-export#link=self:doImportClassCategoryCsv?csv=%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9EID%2C%E8%A6%8F%E6%A0%BCID%2C%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E5%90%8D%0D%0Acc-red%2Ccn-color%2CRed%0D%0A&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-category/class-category-list',
                'body' => [],
            ],
            '会員 CSV から規格 CSV へ進む' => [
                'uri' => 'page://self/admin/customer-csv#link=self:goExportClassName',
                'code' => 200,
                'path' => '/admin/class-name/class-name-export',
                'body' => [],
            ],
            '商品一覧から商品 CSV へ進む' => [
                'uri' => 'page://self/admin/product-list#link=self:goExportProduct',
                'code' => 200,
                'path' => '/admin/product-csv',
                'body' => [],
                'flow' => 'flow-admin-import-products',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-products&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '商品規格の画面から商品と一覧へ進む' => [
                'uri' => 'page://self/admin/product/product-class?productCode=admin-active-001#link=self:goProduct?productCode=admin-active-001,self:goProductList',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E8%A6%8F%E6%A0%BC%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E3%81%A8%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '商品規格を登録し、一覧を表示する' => [
                'uri' => 'page://self/admin/product/product-class?productCode=admin-active-001#link=self:doRegisterProductClass?productCode=admin-active-001&price02=1000&stock=5&csrfToken=fake-csrf-token-bemart-2026,self:goProductList',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
                'flow' => ['flow-admin-define-variations', 'flow-admin-publish-product'],
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations,flow-admin-publish-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E8%A6%8F%E6%A0%BC%E3%82%92%E7%99%BB%E9%8C%B2%E3%81%97%E3%80%81%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B',
            ],
            '規格名を作り、商品の画面から規格設定へ進み、規格を登録する' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:doCreateClassName?classNameLabel=Story%20Class&csrfToken=fake-csrf-token-bemart-2026,self:goProductList,self:goProduct?productCode=admin-active-001,self:goProductClass?productCode=admin-active-001,self:doRegisterProductClass?productCode=admin-active-001&price02=1000&stock=5&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product/product-class',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E5%90%8D%E3%82%92%E4%BD%9C%E3%82%8A%E3%80%81%E5%95%86%E5%93%81%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E8%A8%AD%E5%AE%9A%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E8%A6%8F%E6%A0%BC%E3%82%92%E7%99%BB%E9%8C%B2%E3%81%99%E3%82%8B',
            ],
            '商品の画面から規格設定へ進み、規格を登録する' => [
                'uri' => 'page://self/admin/product?productCode=admin-active-001#link=self:goProductClass?productCode=admin-active-001,self:doRegisterProductClass?productCode=admin-active-001&price02=1000&stock=5&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product/product-class',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E8%A8%AD%E5%AE%9A%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E8%A6%8F%E6%A0%BC%E3%82%92%E7%99%BB%E9%8C%B2%E3%81%99%E3%82%8B',
            ],
            '管理画面トップから基本情報へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goBaseInfo',
                'code' => 200,
                'path' => '/admin/base-info',
                'body' => [],
            ],
            '管理画面トップからブロック一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goBlockList',
                'code' => 200,
                'path' => '/admin/block/block-list',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップから規格分類一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goClassCategoryList',
                'code' => 200,
                'path' => '/admin/class-category/class-category-list',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップから規格一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goClassNameList',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
            ],
            '管理画面トップから会員一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goCustomerList',
                'code' => 200,
                'path' => '/admin/customer-list',
                'body' => [],
            ],
            '管理画面トップから配送方法一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goDeliveryList',
                'code' => 200,
                'path' => '/admin/delivery/delivery-list',
                'body' => [],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからレイアウト一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goLayoutList',
                'code' => 200,
                'path' => '/admin/layout/layout-list',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからログイン履歴へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goLoginHistoryList',
                'code' => 200,
                'path' => '/admin/login-history',
                'body' => [],
                'flow' => 'flow-admin-secure-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからメールテンプレート一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goMailTemplateList',
                'code' => 200,
                'path' => '/admin/mail-template',
                'body' => [],
            ],
            '管理画面トップから新着情報一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goNewsList',
                'code' => 200,
                'path' => '/admin/news/news-list',
                'body' => [],
            ],
            '管理画面トップから受注一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goOrderList',
                'code' => 200,
                'path' => '/admin/order-list',
                'body' => [],
            ],
            '管理画面トップからページ一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goPageList',
                'code' => 200,
                'path' => '/admin/page/page-list',
                'body' => [],
            ],
            '管理画面トップから支払方法一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goPaymentList',
                'code' => 200,
                'path' => '/admin/payment/payment-list',
                'body' => [],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからプラグイン一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goPluginList',
                'code' => 200,
                'path' => '/admin/plugin-list',
                'body' => [],
            ],
            '管理画面トップから商品一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goProductList',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからタグ一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goTagList',
                'code' => 200,
                'path' => '/admin/tag/tag-list',
                'body' => [],
            ],
            '管理画面トップから税率一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goTaxRuleList',
                'code' => 200,
                'path' => '/admin/tax-rule/tax-rule-list',
                'body' => [],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E7%A8%8E%E7%8E%87%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '管理画面トップからテンプレート一覧へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goTemplateList',
                'code' => 200,
                'path' => '/admin/template/template-list',
                'body' => [],
            ],
            '管理画面トップから特定商取引法の画面へ進む' => [
                'uri' => 'page://self/admin/index#link=self:goTradeLawList',
                'code' => 200,
                'path' => '/admin/trade-law',
                'body' => [],
            ],
            '商品一覧からカテゴリ一覧とその CSV へ進む' => [
                'uri' => 'page://self/admin/product-list#link=self:goCategoryList,self:goExportCategory',
                'code' => 200,
                'path' => '/admin/category/csv',
                'body' => [],
            ],
            'カテゴリの編集から商品一覧へ進む' => [
                'uri' => 'page://self/admin/category/edit#link=self:goProductList',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%81%AE%E7%B7%A8%E9%9B%86%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            'カテゴリ一覧から受注 CSV へ進む' => [
                'uri' => 'page://self/admin/category/category-list#link=self:goExportOrder',
                'code' => 200,
                'path' => '/admin/order/export-order',
                'body' => [],
            ],
            '規格一覧から規格分類 CSV へ進む' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:goExportClassCategory',
                'code' => 200,
                'path' => '/admin/class-category/class-category-export',
                'body' => [],
            ],
            '受注一覧から会員 CSV へ進む' => [
                'uri' => 'page://self/admin/order-list#link=self:goExportCustomer',
                'code' => 200,
                'path' => '/admin/customer-csv',
                'body' => [],
            ],
            '会員一覧から規格 CSV へ進む' => [
                'uri' => 'page://self/admin/customer-list#link=self:goExportClassName',
                'code' => 200,
                'path' => '/admin/class-name/class-name-export',
                'body' => [],
            ],
            '支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む' => [
                'uri' => 'page://self/admin/payment/payment-list#link=self:goDeliveryList,self:goTaxRuleList,self:goCalendar',
                'code' => 200,
                'path' => '/admin/calendar',
                'body' => [],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%80%81%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%80%81%E7%A8%8E%E7%8E%87%E3%81%AE%E4%B8%80%E8%A6%A7%E3%82%92%E9%A0%86%E3%81%AB%E3%81%9F%E3%81%A9%E3%82%8A%E3%80%81%E5%96%B6%E6%A5%AD%E6%97%A5%E3%82%AB%E3%83%AC%E3%83%B3%E3%83%80%E3%83%BC%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '新着情報、ページ、ブロック、レイアウトの一覧を順にたどる' => [
                'uri' => 'page://self/admin/news/news-list#link=self:goPageList,self:goBlockList,self:goLayoutList',
                'code' => 200,
                'path' => '/admin/layout/layout-list',
                'body' => [],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%80%81%E3%83%9A%E3%83%BC%E3%82%B8%E3%80%81%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%80%81%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E3%81%AE%E4%B8%80%E8%A6%A7%E3%82%92%E9%A0%86%E3%81%AB%E3%81%9F%E3%81%A9%E3%82%8B',
            ],
            '特定商取引法から CSS の画面と JS の画面へ進む' => [
                'uri' => 'page://self/admin/trade-law#link=self:goContentCss,self:goContentJs',
                'code' => 200,
                'path' => '/admin/content/js',
                'body' => [],
            ],
            'キャッシュ管理からメンテナンスとシステム情報へ進む' => [
                'uri' => 'page://self/admin/content/cache#link=self:goMaintenance,self:goSystemInfo',
                'code' => 200,
                'path' => '/admin/system',
                'body' => [],
                'flow' => 'flow-admin-maintain-site',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%82%AD%E3%83%A3%E3%83%83%E3%82%B7%E3%83%A5%E7%AE%A1%E7%90%86%E3%81%8B%E3%82%89%E3%83%A1%E3%83%B3%E3%83%86%E3%83%8A%E3%83%B3%E3%82%B9%E3%81%A8%E3%82%B7%E3%82%B9%E3%83%86%E3%83%A0%E6%83%85%E5%A0%B1%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            'セキュリティ設定から 2 段階認証の設定へ進み、2 段階認証の画面に戻る' => [
                'uri' => 'page://self/admin/security#link=self:goTwoFactorAuthSet,self:goTwoFactorAuth',
                'code' => 200,
                'path' => '/admin/two-factor-auth',
                'body' => [],
            ],
            '権限からログイン履歴へ進む' => [
                'uri' => 'page://self/admin/authority-role#link=self:goLoginHistoryList',
                'code' => 200,
                'path' => '/admin/login-history',
                'body' => [],
                'flow' => 'flow-admin-secure-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E6%A8%A9%E9%99%90%E3%81%8B%E3%82%89%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            'タグの並び順を変える' => [
                'uri' => 'page://self/admin/tag/tag-list#link=self:doSortNoMove?masterType=tag&rowId=tg-new&sortNo=2&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/sort-no-move',
                'body' => [],
            ],
            '配送方法を一覧で非表示にする' => [
                'uri' => 'page://self/admin/delivery/delivery-list#link=self:doToggleVisible?masterType=delivery&rowId=del-yamato&visible=0&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/toggle-visible',
                'body' => [],
            ],
            '規格に規格分類を追加する' => [
                'uri' => 'page://self/admin/class-category/class-category-list#link=self:doCreateClassCategory?classNameId=cn-color&classCategoryName=Blue&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-category/class-category-list',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E3%81%AB%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B',
            ],
            'CSV からカテゴリをインポートする' => [
                'uri' => 'page://self/admin/category/category-list#link=self:doImportCategoryCsv?csv=categoryId%2CcategoryName%0D%0Acat-story%2CStory%0D%0A&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/category/category-list',
                'body' => [],
            ],
            '商品一覧から商品 CSV へ進み、商品をインポートする' => [
                'uri' => 'page://self/admin/product-list#link=self:goExportProduct,self:doImportProductCsv?csv=productCode%2CproductName%2Cprice02%0D%0Astory-csv-001%2CStory%20CSV%20Product%2C1200%0D%0A&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product-list',
                'body' => [],
                'flow' => 'flow-admin-import-products',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-products&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%20CSV%20%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%95%86%E5%93%81%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B',
            ],
            'プラグインを有効にする' => [
                'uri' => 'page://self/admin/plugin-list#link=self:doEnablePlugin?pluginCode=Sample%2FDisabledPlugin&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/plugin-enable',
                'body' => [],
                'flow' => 'flow-admin-extend-with-plugin',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title&title=%E3%83%97%E3%83%A9%E3%82%B0%E3%82%A4%E3%83%B3%E3%82%92%E6%9C%89%E5%8A%B9%E3%81%AB%E3%81%99%E3%82%8B',
            ],
            'プラグインを無効にする' => [
                'uri' => 'page://self/admin/plugin-list#link=self:doDisablePlugin?pluginCode=Sample%2FDisabledPlugin&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/plugin-disable',
                'body' => [],
            ],
            'プラグインをアンインストールする' => [
                'uri' => 'page://self/admin/plugin-list#link=self:doUninstallPlugin?pluginCode=Sample%2FDisabledPlugin&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/plugin',
                'body' => [],
            ],
            '出荷 CSV をインポートする' => [
                'uri' => 'page://self/admin/order/export-shipping#link=self:doImportShippingCsv?csv=orderNo%2CtrackingNumber%0D%0Apast0000000000000000000000000001%2CTRK0002%0D%0A&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order/import-shipping',
                'body' => ['imported' => 1],
                'flow' => 'flow-admin-import-shipping',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title&title=%E5%87%BA%E8%8D%B7%20CSV%20%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B',
            ],
            '受注一覧から出荷 CSV へ進み、出荷結果を取り込む' => [
                'uri' => 'page://self/admin/order-list#link=self:goExportShipping,self:doImportShippingCsv?csv=orderNo%2CtrackingNumber%0D%0Apast0000000000000000000000000001%2CTRK0002%0D%0A&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order/import-shipping',
                'body' => ['imported' => 1],
                'flow' => 'flow-admin-import-shipping',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%87%BA%E8%8D%B7%20CSV%20%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%87%BA%E8%8D%B7%E7%B5%90%E6%9E%9C%E3%82%92%E5%8F%96%E3%82%8A%E8%BE%BC%E3%82%80',
            ],
        ];
    }

    /**
     * Admin stories that read and change the order the Fake fixtures hold.
     *
     * @return array<string, Story>
     */
    public static function forAdminOrders(): array
    {
        return [
            '受注を一覧から選んで編集し、ステータスを変える' => [
                'uri' => 'page://self/admin/order-list#link=self:goOrder?orderNo=past0000000000000000000000000001,self:doUpdateOrder?orderNo=past0000000000000000000000000001&discount=100&csrfToken=fake-csrf-token-bemart-2026,self:doUpdateOrderStatus?orderNo=past0000000000000000000000000001&orderStatus=5&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order-status',
                'body' => [],
                'flow' => 'flow-admin-fulfill-order',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%81%B8%E3%82%93%E3%81%A7%E7%B7%A8%E9%9B%86%E3%81%97%E3%80%81%E3%82%B9%E3%83%86%E3%83%BC%E3%82%BF%E3%82%B9%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B',
            ],
            '受注を一覧から編集画面で開いて更新する' => [
                'uri' => 'page://self/admin/order-list#link=self:goOrderEdit?orderNo=past0000000000000000000000000001,self:doUpdateOrder?orderNo=past0000000000000000000000000001&discount=100&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order',
                'body' => [],
                'flow' => ['flow-admin-create-order', 'flow-admin-fulfill-order'],
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order,flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E7%B7%A8%E9%9B%86%E7%94%BB%E9%9D%A2%E3%81%A7%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '空の編集画面からの受注作成は、明細が不完全なので断られる' => [
                'uri' => 'page://self/admin/order-list#link=self:goOrderEdit,self:doCreateOrder?customerId=0123456789abcdef0123456789abcdef&paymentMethodId=2&orderItems%5B0%5D%5BproductCode%5D=sample-001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 400,
                'path' => '/admin/order/create',
                'body' => ['message' => 'orderItems'],
                'flow' => 'flow-admin-create-order',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order&tagOnly=1&label=title&title=%E7%A9%BA%E3%81%AE%E7%B7%A8%E9%9B%86%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%81%AE%E5%8F%97%E6%B3%A8%E4%BD%9C%E6%88%90%E3%81%AF%E3%80%81%E6%98%8E%E7%B4%B0%E3%81%8C%E4%B8%8D%E5%AE%8C%E5%85%A8%E3%81%AA%E3%81%AE%E3%81%A7%E6%96%AD%E3%82%89%E3%82%8C%E3%82%8B',
            ],
            '受注の送り状番号を更新する' => [
                'uri' => 'page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:doUpdateTrackingNumber?orderNo=past0000000000000000000000000001&trackingNumber=TRK0001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order/tracking-number',
                'body' => ['trackingNumber' => 'TRK0001'],
                'flow' => 'flow-admin-fulfill-order',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%81%AE%E9%80%81%E3%82%8A%E7%8A%B6%E7%95%AA%E5%8F%B7%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
            '受注メールを作って確認し、送る' => [
                'uri' => 'page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:goOrderMail?orderNo=past0000000000000000000000000001,self:goOrderMailConfirm?orderNo=past0000000000000000000000000001,self:doSendOrderMail?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order/send-mail',
                'body' => ['mailSubject' => '注文確認メール'],
                'flow' => 'flow-admin-mail-customer',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%83%A1%E3%83%BC%E3%83%AB%E3%82%92%E4%BD%9C%E3%81%A3%E3%81%A6%E7%A2%BA%E8%AA%8D%E3%81%97%E3%80%81%E9%80%81%E3%82%8B',
            ],
            '受注ページから帳票 PDF を要求すると、未実装（501）が返る' => [
                'uri' => 'page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:goExportOrderPdf?orderNo=past0000000000000000000000000001',
                'code' => 501,
                'path' => '/admin/order/export-order-pdf',
                'body' => [],
            ],
            '受注ページから出荷通知を送る' => [
                'uri' => 'page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:doSendShippingNotifyMail?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order/shipping-notify-mail',
                'body' => [],
                'flow' => 'flow-admin-fulfill-order',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E5%87%BA%E8%8D%B7%E9%80%9A%E7%9F%A5%E3%82%92%E9%80%81%E3%82%8B',
            ],
            '受注のお届け先を更新する' => [
                'uri' => 'page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:goOrderShippingAddress?orderNo=past0000000000000000000000000001,self:doUpdateOrderShippingAddress?orderNo=past0000000000000000000000000001&name01=%E5%B1%B1%E7%94%B0&name02=%E5%A4%AA%E9%83%8E&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%AE%AE%E5%89%8D1-1-1&phoneNumber=0312345678&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/order/shipping-address',
                'body' => [],
                'flow' => 'flow-admin-fulfill-order',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%81%AE%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B',
            ],
        ];
    }

    /**
     * Stories a signed-in customer follows, run with StoryModule::MEMBER_ID.
     *
     * @return array<string, Story>
     */
    public static function forMembers(): array
    {
        return [
            'マイページから注文履歴へ進む' => [
                'uri' => 'page://self/mypage#link=self:goOrderHistory',
                'code' => 200,
                'path' => '/mypage/order-history',
                'body' => [],
            ],
            'マイページから商品一覧へ進む' => [
                'uri' => 'page://self/mypage#link=self:goProductList',
                'code' => 200,
                'path' => '/products',
                'body' => [],
                'flow' => 'flow-customer-find-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title&title=%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '会員情報を変更して完了画面に着き、マイページに戻る' => [
                'uri' => 'page://self/mypage#link=self:goMypageChange,self:doUpdateCustomer?email=alice%40example.com&name01=%E5%B1%B1%E7%94%B0&name02=%E3%82%A2%E3%83%AA%E3%82%B9&kana01=%E3%83%A4%E3%83%9E%E3%83%80&kana02=%E3%82%A2%E3%83%AA%E3%82%B9&phoneNumber=0312345678&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&csrfToken=fake-csrf-token-bemart-2026,self:goMypageChangeComplete,self:goMypage',
                'code' => 200,
                'path' => '/mypage',
                'body' => [],
                'flow' => 'flow-customer-change-profile',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-change-profile&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E6%83%85%E5%A0%B1%E3%82%92%E5%A4%89%E6%9B%B4%E3%81%97%E3%81%A6%E5%AE%8C%E4%BA%86%E7%94%BB%E9%9D%A2%E3%81%AB%E7%9D%80%E3%81%8D%E3%80%81%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
            '会員情報変更画面からマイページに戻る' => [
                'uri' => 'page://self/mypage/change#link=self:goMypage',
                'code' => 200,
                'path' => '/mypage',
                'body' => [],
            ],
            'お気に入り一覧でお気に入りを追加して削除する' => [
                'uri' => 'page://self/mypage#link=self:goFavoriteList,self:doAddFavorite?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026,self:doRemoveFavorite?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/mypage/favorite-list',
                'body' => [],
                'flow' => 'flow-customer-favorite',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title&title=%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E4%B8%80%E8%A6%A7%E3%81%A7%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%97%E3%81%A6%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B',
            ],
            '退会を確認して完了する' => [
                'uri' => 'page://self/mypage#link=self:goMypageWithdraw,self:goMypageWithdrawConfirm,self:doWithdrawCustomer?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/mypage/withdraw-complete',
                'body' => [],
                'flow' => 'flow-customer-withdraw',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title&title=%E9%80%80%E4%BC%9A%E3%82%92%E7%A2%BA%E8%AA%8D%E3%81%97%E3%81%A6%E5%AE%8C%E4%BA%86%E3%81%99%E3%82%8B',
            ],
            '退会確認からマイページに戻る' => [
                'uri' => 'page://self/mypage/withdraw-confirm#link=self:goMypage',
                'code' => 200,
                'path' => '/mypage',
                'body' => [],
            ],
            'お気に入り一覧から退会へ進む' => [
                'uri' => 'page://self/mypage/favorite-list#link=self:goMypageWithdraw',
                'code' => 200,
                'path' => '/mypage/withdraw',
                'body' => [],
                'flow' => 'flow-customer-withdraw',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title&title=%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%80%80%E4%BC%9A%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '商品ページでお気に入りに追加する' => [
                'uri' => 'page://self/product?productCode=sample-001#link=self:doAddFavorite?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/mypage/favorite-list',
                'body' => [],
                'flow' => 'flow-customer-favorite',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%A7%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E3%81%AB%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B',
            ],
            '会員情報変更からお届け先一覧へ進み、お届け先を追加する' => [
                'uri' => 'page://self/mypage/change-complete#link=self:goCustomerAddressList,self:doCreateCustomerAddress?name01=%E5%B1%B1%E7%94%B0&name02=%E8%8A%B1%E5%AD%90&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&phoneNumber=0312345678&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/mypage/address-list',
                'body' => [],
                'flow' => 'flow-customer-manage-address',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E6%83%85%E5%A0%B1%E5%A4%89%E6%9B%B4%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B',
            ],
            'お届け先一覧でお届け先を更新して削除する' => [
                'uri' => 'page://self/mypage/address-list#link=self:doUpdateCustomerAddress?addressId=addr00000000000000000000000000a1&addr01=%E6%B8%AF%E5%8C%BA&csrfToken=fake-csrf-token-bemart-2026,self:doDeleteCustomerAddress?addressId=addr00000000000000000000000000a1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/mypage/address-list',
                'body' => [],
                'flow' => 'flow-customer-manage-address',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%A7%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%81%A6%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B',
            ],
            'お届け先画面からお届け先一覧に戻る' => [
                'uri' => 'page://self/mypage/address?addressId=addr00000000000000000000000000a1#link=self:goCustomerAddressList',
                'code' => 200,
                'path' => '/mypage/address-list',
                'body' => [],
                'flow' => 'flow-customer-manage-address',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
            'お届け先一覧からマイページを経てお気に入りへ進む' => [
                'uri' => 'page://self/mypage/address-list#link=self:goMypage,self:goFavoriteList',
                'code' => 200,
                'path' => '/mypage/favorite-list',
                'body' => [],
                'flow' => 'flow-customer-favorite',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%82%92%E7%B5%8C%E3%81%A6%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '会員トップからお届け先一覧へ進み、お届け先を追加する' => [
                'uri' => 'page://self/mypage#link=self:goCustomerAddressList,self:doCreateCustomerAddress?name01=%E5%B1%B1%E7%94%B0&name02=%E8%8A%B1%E5%AD%90&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&phoneNumber=0312345678&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/mypage/address-list',
                'body' => [],
                'flow' => 'flow-customer-manage-address',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B',
            ],
            'マイページからカートへ進み、商品を追加する' => [
                'uri' => 'page://self/mypage#link=self:goCart,self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E3%82%AB%E3%83%BC%E3%83%88%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%95%86%E5%93%81%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B',
            ],
            'カートの数量を変える' => [
                'uri' => 'page://self/cart#link=self:doUpdateCartItemQuantity?productCode=sample-001&quantity=2&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AE%E6%95%B0%E9%87%8F%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B',
            ],
            'カートに商品を入れて外す' => [
                'uri' => 'page://self/cart#link=self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026,self:doRemoveCartItem?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E5%95%86%E5%93%81%E3%82%92%E5%85%A5%E3%82%8C%E3%81%A6%E5%A4%96%E3%81%99',
            ],
            '注文手続きで注文を確認して確定する' => [
                'uri' => 'page://self/mypage#link=self:goCart,self:goCheckoutEntry,self:doConfirmOrder?preOrderId=aceface0000000000000000000000000000a11ce&payment=2&csrfToken=fake-csrf-token-bemart-2026,self:doCheckout?preOrderId=aceface0000000000000000000000000000a11ce&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/shopping/complete',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%A7%E6%B3%A8%E6%96%87%E3%82%92%E7%A2%BA%E8%AA%8D%E3%81%97%E3%81%A6%E7%A2%BA%E5%AE%9A%E3%81%99%E3%82%8B',
            ],
            '決済の確認に失敗すると、エラー画面からカートに戻り、商品が残っている' => [
                'uri' => 'page://self/mypage#link=self:goCart,self:goCheckoutEntry,self:doConfirmOrder?preOrderId=aceface0000000000000000000000000000a11ce&payment=9&csrfToken=fake-csrf-token-bemart-2026,self:goCart',
                'code' => 200,
                'path' => '/cart',
                'body' => ['carts.0.items.0.productCode' => 'sample-001'],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B1%BA%E6%B8%88%E3%81%AE%E7%A2%BA%E8%AA%8D%E3%81%AB%E5%A4%B1%E6%95%97%E3%81%99%E3%82%8B%E3%81%A8%E3%80%81%E3%82%A8%E3%83%A9%E3%83%BC%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E6%88%BB%E3%82%8A%E3%80%81%E5%95%86%E5%93%81%E3%81%8C%E6%AE%8B%E3%81%A3%E3%81%A6%E3%81%84%E3%82%8B',
            ],
            '購入完了からマイページへ進む' => [
                'uri' => 'page://self/mypage#link=self:goCart,self:goCheckoutEntry,self:doConfirmOrder?preOrderId=aceface0000000000000000000000000000a11ce&payment=2&csrfToken=fake-csrf-token-bemart-2026,self:doCheckout?preOrderId=aceface0000000000000000000000000000a11ce&csrfToken=fake-csrf-token-bemart-2026,self:goMypage',
                'code' => 200,
                'path' => '/mypage',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E8%B3%BC%E5%85%A5%E5%AE%8C%E4%BA%86%E3%81%8B%E3%82%89%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '注文手続きでお届け先を選ぶ' => [
                'uri' => 'page://self/cart#link=self:goCheckoutEntry,self:goShoppingShipping,self:doSelectShippingAddress?shippingAddressId=addr00000000000000000000000000a1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/shopping',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%A7%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E9%81%B8%E3%81%B6',
            ],
            '注文手続きでお届け先を編集する' => [
                'uri' => 'page://self/cart#link=self:goCheckoutEntry,self:goShoppingShippingEdit,self:doUpdateShippingAddress?name01=%E5%B1%B1%E7%94%B0&name02=%E8%8A%B1%E5%AD%90&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&phoneNumber=0312345678&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/shopping',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%A7%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E7%B7%A8%E9%9B%86%E3%81%99%E3%82%8B',
            ],
            'お届け先の選択から複数お届け先へ進み、注文手続きに戻る' => [
                'uri' => 'page://self/cart#link=self:goCheckoutEntry,self:goShoppingShipping,self:goShoppingShippingMultiple,self:goShopping',
                'code' => 200,
                'path' => '/shopping',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E9%81%B8%E6%8A%9E%E3%81%8B%E3%82%89%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
            'ログインした会員の注文手続きがエラー画面で終わり、カートに戻る' => [
                'uri' => 'page://self/shopping#link=self:goShoppingError,self:goCart',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => 'flow-customer-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%97%E3%81%9F%E4%BC%9A%E5%93%A1%E3%81%AE%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%8C%E3%82%A8%E3%83%A9%E3%83%BC%E7%94%BB%E9%9D%A2%E3%81%A7%E7%B5%82%E3%82%8F%E3%82%8A%E3%80%81%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E6%88%BB%E3%82%8B',
            ],
        ];
    }

    /**
     * Stories of a customer who has ordered before, run with StoryModule::BUYER_ID.
     *
     * The Fake order history belongs to this customer, who has no profile, so the dashboard is out of reach.
     *
     * @return array<string, Story>
     */
    public static function forBuyers(): array
    {
        return [
            '注文履歴から過去の注文を開く' => [
                'uri' => 'page://self/mypage/order-history#link=self:goMypageHistory?orderNo=past0000000000000000000000000001',
                'code' => 200,
                'path' => '/mypage/history',
                'body' => ['orderNo' => 'past0000000000000000000000000001'],
                'flow' => 'flow-customer-reorder',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E5%B1%A5%E6%AD%B4%E3%81%8B%E3%82%89%E9%81%8E%E5%8E%BB%E3%81%AE%E6%B3%A8%E6%96%87%E3%82%92%E9%96%8B%E3%81%8F',
            ],
            '過去の注文からその商品へ進む' => [
                'uri' => 'page://self/mypage/history?orderNo=past0000000000000000000000000001#link=self:goProduct?productCode=sample-001',
                'code' => 200,
                'path' => '/product',
                'body' => ['productCode' => 'sample-001'],
                'flow' => 'flow-customer-find-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title&title=%E9%81%8E%E5%8E%BB%E3%81%AE%E6%B3%A8%E6%96%87%E3%81%8B%E3%82%89%E3%81%9D%E3%81%AE%E5%95%86%E5%93%81%E3%81%B8%E9%80%B2%E3%82%80',
            ],
            '過去の注文を買い直す' => [
                'uri' => 'page://self/mypage/history?orderNo=past0000000000000000000000000001#link=self:doReorder?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/cart',
                'body' => [],
                'flow' => 'flow-customer-reorder',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title&title=%E9%81%8E%E5%8E%BB%E3%81%AE%E6%B3%A8%E6%96%87%E3%82%92%E8%B2%B7%E3%81%84%E7%9B%B4%E3%81%99',
            ],
        ];
    }

    /** @return array<string, Refusal> */
    public static function unfollowable(): array
    {
        return [
            'トップページには送信リンクがない' => [
                'uri' => 'page://self/#link=self:doSubmitContact?contactName01=%E5%B1%B1%E7%94%B0&contactName02=%E5%A4%AA%E9%83%8E&contactEmail=yamada%40example.com&contactContents=A%20story%20asks%20a%20question.&csrfToken=fake-csrf-token-bemart-2026',
                'exception' => LinkRelException::class,
                'flow' => 'flow-customer-inquiry',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title&title=%E3%83%88%E3%83%83%E3%83%97%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%AB%E3%81%AF%E9%80%81%E4%BF%A1%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%8C%E3%81%AA%E3%81%84',
            ],
            'ストーリー中に作った ID は URI に入らない' => [
                'uri' => 'page://self/admin/news/news-list#link=self:doUpdateNews?newsTitle=Unreachable&csrfToken=fake-csrf-token-bemart-2026',
                'exception' => ParameterException::class,
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E3%82%B9%E3%83%88%E3%83%BC%E3%83%AA%E3%83%BC%E4%B8%AD%E3%81%AB%E4%BD%9C%E3%81%A3%E3%81%9F%20ID%20%E3%81%AF%20URI%20%E3%81%AB%E5%85%A5%E3%82%89%E3%81%AA%E3%81%84',
            ],
            '書き込みメソッドにだけ宣言したリンクは、読む画面にない' => [
                'uri' => 'page://self/admin/delivery/delivery?deliveryId=del-yamato#link=self:goDeliveryList',
                'exception' => LinkRelException::class,
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%97%E3%81%9F%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%AF%E3%80%81%E8%AA%AD%E3%82%80%E7%94%BB%E9%9D%A2%E3%81%AB%E3%81%AA%E3%81%84',
            ],
            '送り状番号はお届け先の書き込みメソッドにだけ宣言されている' => [
                'uri' => 'page://self/admin/order/shipping-address?orderNo=past0000000000000000000000000001#link=self:doUpdateTrackingNumber?orderNo=past0000000000000000000000000001&trackingNumber=TRK0001&csrfToken=fake-csrf-token-bemart-2026',
                'exception' => LinkRelException::class,
                'flow' => 'flow-admin-fulfill-order',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E9%80%81%E3%82%8A%E7%8A%B6%E7%95%AA%E5%8F%B7%E3%81%AF%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%95%E3%82%8C%E3%81%A6%E3%81%84%E3%82%8B',
            ],
            'パスワードフォームは送信リンクを宣言しない' => [
                'uri' => 'page://self/admin/change-password#link=self:doChangePassword?currentPassword=a&newPassword=b&csrfToken=fake-csrf-token-bemart-2026',
                'exception' => LinkRelException::class,
            ],
            'ブロック一覧はブロック画面を書き込みメソッドにだけ宣言する' => [
                'uri' => 'page://self/admin/block/block-list#link=self:goBlock',
                'exception' => LinkRelException::class,
            ],
            'お届け先の編集は会員画面を書き込みメソッドにだけ宣言する' => [
                'uri' => 'page://self/admin/customer-delivery-edit?customerId=0123456789abcdef0123456789abcdef#link=self:goCustomer',
                'exception' => LinkRelException::class,
                'flow' => 'flow-admin-manage-customer',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E7%B7%A8%E9%9B%86%E3%81%AF%E4%BC%9A%E5%93%A1%E7%94%BB%E9%9D%A2%E3%82%92%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%99%E3%82%8B',
            ],
            '非会員の注文手続きは未実装で、GET /shopping は客をログインへ送る' => [
                'uri' => 'page://self/shopping/non-member#link=self:doSubmitNonMember?name01=%E5%B1%B1%E7%94%B0&name02=%E5%A4%AA%E9%83%8E&kana01=%E3%83%A4%E3%83%9E%E3%83%80&kana02=%E3%82%BF%E3%83%AD%E3%82%A6&email=taro%40example.com&phoneNumber=0312345678&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7&addr02=1-1&csrfToken=fake-csrf-token-bemart-2026',
                'exception' => LinkException::class,
                'flow' => 'flow-customer-guest-purchase',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title&title=%E9%9D%9E%E4%BC%9A%E5%93%A1%E3%81%AE%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%AF%E6%9C%AA%E5%AE%9F%E8%A3%85%E3%81%A7%E3%80%81GET%20%2Fshopping%20%E3%81%AF%E5%AE%A2%E3%82%92%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%B8%E9%80%81%E3%82%8B',
            ],
        ];
    }

    /**
     * The first request posts `query` with `file`, a path from the project root.
     *
     * @return array<string, Upload>
     */
    public static function uploads(): array
    {
        return [
            'テンプレートを追加すると、また追加フォームが開く' => [
                'uri' => 'page://self/admin/template/template-add#link=self:goTemplateInstall',
                'query' => ['templateCode' => 'story-template', 'templateName' => 'Story Template', 'csrfToken' => 'fake-csrf-token-bemart-2026'],
                'file' => 'tests/fixtures/template-upload.zip',
                'code' => 200,
                'path' => '/admin/template/template-add',
                'flow' => 'flow-admin-change-design',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title&title=%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B%E3%81%A8%E3%80%81%E3%81%BE%E3%81%9F%E8%BF%BD%E5%8A%A0%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%8C%E9%96%8B%E3%81%8F',
            ],
        ];
    }

    /**
     * Stories that read back what they wrote, so they need the SQL context.
     *
     * @return array<string, Story>
     */
    public static function persisted(): array
    {
        return [
            '作成した新着情報がその URL で表示される' => [
                'uri' => 'page://self/admin/news/news-list#link=self:doCreateNews?newsTitle=Story%20News&publishDate=2027-03-01%2000%3A00%3A00&newsDescription=Created%20by%20a%20story.&newsUrl=https%3A%2F%2Fexample.com%2Fstory-news&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/news/news',
                'body' => ['newsTitle' => 'Story News'],
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '新着情報の ID で次のリンクの href テンプレートが埋まる' => [
                'uri' => 'page://self/admin/news/news-list#link=self:doCreateNews?newsTitle=Story%20News&publishDate=2027-03-01%2000%3A00%3A00&newsDescription=Created%20by%20a%20story.&newsUrl=https%3A%2F%2Fexample.com%2Fstory-news&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026,self:doUpdateNews?newsTitle=Story%20News%20Updated&publishDate=2027-03-02%2000%3A00%3A00&newsDescription=Updated%20by%20a%20story.&newsUrl=https%3A%2F%2Fexample.com%2Fstory-news-updated&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/news/news',
                'body' => ['newsTitle' => 'Story News Updated'],
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%81%AE%20ID%20%E3%81%A7%E6%AC%A1%E3%81%AE%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%AE%20href%20%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8C%E5%9F%8B%E3%81%BE%E3%82%8B',
            ],
            '削除した新着情報が一覧から消える' => [
                'uri' => 'page://self/admin/news/news-list#link=self:doCreateNews?newsTitle=Story%20News&publishDate=2027-03-01%2000%3A00%3A00&newsDescription=Created%20by%20a%20story.&newsUrl=https%3A%2F%2Fexample.com%2Fstory-news&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026,self:doUpdateNews?newsTitle=Story%20News%20Updated&publishDate=2027-03-02%2000%3A00%3A00&newsDescription=Updated%20by%20a%20story.&newsUrl=https%3A%2F%2Fexample.com%2Fstory-news-updated&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026,self:doDeleteNews?csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/news/news-list',
                'body' => [],
                'flow' => 'flow-admin-publish-news',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B',
            ],
            '客がトップページから会員登録する' => [
                'uri' => 'page://self/#link=self:goCustomerRegistration,self:doRegisterCustomer?email=story%40example.com&email_confirm=story%40example.com&password=Story-pass-2026&password_confirm=Story-pass-2026&name01=%E7%89%A9%E8%AA%9E&name02=%E5%A4%AA%E9%83%8E&kana01=%E3%83%A2%E3%83%8E%E3%82%AC%E3%82%BF%E3%83%AA&kana02=%E3%82%BF%E3%83%AD%E3%82%A6&phoneNumber=0312345678&postalCode=1000001&pref=13&addr01=%E5%8D%83%E4%BB%A3%E7%94%B0%E5%8C%BA&addr02=%E5%8D%83%E4%BB%A3%E7%94%B01-1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/entry/complete',
                'body' => [],
                'flow' => 'flow-customer-register',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E5%AE%A2%E3%81%8C%E3%83%88%E3%83%83%E3%83%97%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E3%81%99%E3%82%8B',
            ],
            '作成したページがその URL で表示される' => [
                'uri' => 'page://self/admin/page/page-list#link=self:doCreatePage?pageName=Story%20Page&pageUrl=story-page&pageFileName=story_page&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/page/page',
                'body' => ['pageName' => 'Story Page'],
                'flow' => 'flow-admin-publish-page',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '作成したブロックがその URL で表示される' => [
                'uri' => 'page://self/admin/block/block-list#link=self:doCreateBlock?blockName=Story%20Block&blockFileName=story_block_new&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/block/block',
                'body' => ['blockName' => 'Story Block'],
            ],
            '作成した商品がその URL で表示される' => [
                'uri' => 'page://self/admin/product-new#link=self:doCreateProduct?productCode=story-product&productName=Story%20Product&price02=2468&stock=8&productStatus=1&description=Created%20by%20a%20story.&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product',
                'body' => ['productName' => 'Story Product'],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '作成した商品をコピーし、コピーがその URL で表示される' => [
                'uri' => 'page://self/admin/product-new#link=self:doCreateProduct?productCode=story-product&productName=Story%20Product&price02=2468&stock=8&productStatus=1&description=Created%20by%20a%20story.&csrfToken=fake-csrf-token-bemart-2026,self:doCopyProduct?productCode=story-product&newProductCode=story-product.copy&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/product',
                'body' => ['productCode' => 'story-product.copy', 'productName' => '(コピー) Story Product'],
                'flow' => 'flow-admin-publish-product',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%82%92%E3%82%B3%E3%83%94%E3%83%BC%E3%81%97%E3%80%81%E3%82%B3%E3%83%94%E3%83%BC%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '作成したカテゴリがその URL で表示される' => [
                'uri' => 'page://self/admin/category/category-list#link=self:doCreateCategory?categoryName=Story%20Category&sortNo=90&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/category/category',
                'body' => ['categoryName' => 'Story Category'],
            ],
            '作成した規格がその URL で表示される' => [
                'uri' => 'page://self/admin/class-name/class-name-list#link=self:doCreateClassName?classNameLabel=Story%20Class&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/class-name/class-name-list',
                'body' => [],
                'flow' => 'flow-admin-define-variations',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E8%A6%8F%E6%A0%BC%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '作成した支払方法がその URL で表示される' => [
                'uri' => 'page://self/admin/payment/payment-list#link=self:doCreatePayment?paymentMethodName=Story%20Pay&charge=220&ruleMin=0&ruleMax=999999&visible=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/payment/payment',
                'body' => ['payment.paymentMethodName' => 'Story Pay'],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '作成した配送方法がその URL で表示される' => [
                'uri' => 'page://self/admin/delivery/delivery-list#link=self:doCreateDelivery?deliveryName=Story%20Delivery&visible=1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/delivery/delivery',
                'body' => ['delivery.deliveryName' => 'Story Delivery'],
                'flow' => 'flow-admin-open-shop',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
            '作成したタグがその URL で表示される' => [
                'uri' => 'page://self/admin/tag/tag-list#link=self:doCreateTag?tagName=Story%20Tag&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/tag/tag-list',
                'body' => [],
            ],
            '作成した会員がその URL で表示される' => [
                'uri' => 'page://self/admin/customer-list#link=self:doCreateCustomer?email=story-customer%40example.com&password=Story-pass-2026&name01=%E7%AE%A1%E7%90%86&name02=%E9%A1%A7%E5%AE%A2&kana01=%E3%82%AB%E3%83%B3%E3%83%AA&kana02=%E3%82%B3%E3%82%AD%E3%83%A3%E3%82%AF&phoneNumber=0312345678&postalCode=1000001&pref=13&addr01=%E5%8D%83%E4%BB%A3%E7%94%B0%E5%8C%BA&addr02=%E7%AE%A1%E7%90%861-1&csrfToken=fake-csrf-token-bemart-2026',
                'code' => 200,
                'path' => '/admin/customer',
                'body' => ['email' => 'story-customer@example.com'],
                'flow' => 'flow-admin-manage-customer',
                'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E4%BC%9A%E5%93%A1%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B',
            ],
        ];
    }
}
