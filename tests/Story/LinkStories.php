<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Tests\Story;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\LinkException;
use BEAR\Resource\Exception\LinkRelException;
use BEAR\Resource\Exception\ParameterException;
use MyVendor\BeMart\Tests\Fake\Csrf\FakeCsrfToken;

use function dirname;
use function http_build_query;
use function uri_template;

/**
 * Stories a client follows from one URI, each named by what it shows.
 *
 * Each URI is a URI template expanded with the values of its story. A link whose query holds a list writes that query
 * with http_build_query(), the form LinkType::listFromUri() reads.
 *
 * A row is the URI, then the code, path and body subset of the response the story ends on, then the `flow-*` user story
 * of tags.html the row walks, all or part of it (a list when it walks several; none when it walks no story).
 *
 * @psalm-type StoryRow = array{0: string, 1: int, 2: string, 3: array<string, mixed>, 4?: string|list<string>}
 */
final class LinkStories
{
    private const string MEMBER_ADDRESS = 'addr00000000000000000000000000a1';
    private const string PAST_ORDER = 'past0000000000000000000000000001';
    private const string MEMBER_CUSTOMER = '0123456789abcdef0123456789abcdef';
    /** The order the Fake shopping fixtures hold for the checkout of StoryModule::MEMBER_ID */
    private const string PRE_ORDER = 'aceface0000000000000000000000000000a11ce';

    /**
     * @return array<string, StoryRow>
     */
    public static function followable(): array
    {
        return self::forGuests() + self::forAdmins();
    }

    /**
     * Stories a guest follows. Same row shape as followable().
     *
     * @return array<string, StoryRow>
     */
    public static function forGuests(): array
    {
        $inquiry = 'page://self/#link=self:goContactForm,self:doSubmitContact{?form*}';
        $item = self::form(['productCode' => 'sample-001', 'quantity' => '1']);

        return self::guest($inquiry, $item) + self::guestAccountAndHelp() + self::guestPurchase();
    }

    /**
     * @param array<string, string> $item
     *
     * @return array<string, StoryRow>
     */
    private static function guest(string $inquiry, array $item): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title&title=%E5%95%8F%E3%81%84%E5%90%88%E3%82%8F%E3%81%9B%E3%81%AB%E5%8F%97%E4%BB%98%E7%95%AA%E5%8F%B7%E3%81%8C%E8%BF%94%E3%82%8B
            '問い合わせに受付番号が返る' => [
                uri_template($inquiry, ['form' => self::form(self::inquiry())]),
                Code::OK,
                '/contact/complete',
                [],
                'flow-customer-inquiry',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title&title=%E6%96%AD%E3%82%89%E3%82%8C%E3%81%9F%E5%95%8F%E3%81%84%E5%90%88%E3%82%8F%E3%81%9B%E3%81%A7%E9%81%B7%E7%A7%BB%E3%81%8C%E6%AD%A2%E3%81%BE%E3%82%8B
            '断られた問い合わせで遷移が止まる' => [
                uri_template($inquiry . ',self:goTop', ['form' => self::form(['contactEmail' => 'not-an-email', 'mode' => 'contact'] + self::inquiry())]),
                Code::BAD_REQUEST,
                '/contact',
                [],
                'flow-customer-inquiry',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title&title=%E5%AE%A2%E3%81%8C%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E5%95%86%E5%93%81%E3%82%92%E5%85%A5%E3%82%8C%E3%80%81%E9%9D%9E%E4%BC%9A%E5%93%A1%E3%81%A8%E3%81%97%E3%81%A6%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%B8%E9%80%B2%E3%82%80
            '客がカートに商品を入れ、非会員として注文手続きへ進む' => [
                uri_template('page://self/cart#link=self:doAddCartItem{?item*},self:goCheckoutEntry,self:goShoppingNonMember', ['item' => $item]),
                Code::OK,
                '/shopping/non-member',
                [],
                'flow-customer-guest-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product,flow-customer-guest-purchase&tagOnly=1&label=title&title=%E5%AE%A2%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%A7%E5%95%86%E5%93%81%E3%82%92%E8%A6%8B%E3%81%A4%E3%81%91%E3%81%A6%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E5%85%A5%E3%82%8C%E3%82%8B
            '客が一覧で商品を見つけてカートに入れる' => [
                uri_template(
                    'page://self/#link=self:goProductList{?nameKeyword},self:goProduct{?productCode},self:doAddCartItem{?item*}',
                    ['nameKeyword' => 'sample', 'productCode' => 'sample-001', 'item' => $item],
                ),
                Code::OK,
                '/cart',
                [],
                ['flow-customer-find-product', 'flow-customer-guest-purchase'],
            ],
        ];
    }

    /**
     * Help, registration and the account pages a guest reaches
     *
     * @return array<string, StoryRow>
     */
    private static function guestAccountAndHelp(): array
    {
        $help = static fn (string $rel): string => 'self:' . $rel . ',self:goTop,';

        return [
            'どのヘルプページからもトップに戻る' => [
                'page://self/#link=' . $help('goHelpAbout') . $help('goHelpGuide') . $help('goHelpAgreement') . $help('goHelpPrivacy') . 'self:goHelpTradeLaw',
                Code::OK,
                '/help/trade-law',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E7%A2%BA%E8%AA%8D%E3%81%8B%E3%82%89%E3%83%88%E3%83%83%E3%83%97%E3%81%AB%E6%88%BB%E3%82%8A%E3%80%81%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%B8%E9%80%B2%E3%82%80
            '会員登録確認からトップに戻り、ログインへ進む' => [
                'page://self/entry#link=self:goCustomerRegistrationConfirm,self:goTop,self:goLogin',
                Code::OK,
                '/login',
                [],
                'flow-customer-register',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%B8%E9%80%B2%E3%82%80
            'ログイン画面から会員登録フォームへ進む' => [
                'page://self/login#link=self:goCustomerRegistration',
                Code::OK,
                '/entry',
                [],
                'flow-customer-register',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reset-password&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%83%91%E3%82%B9%E3%83%AF%E3%83%BC%E3%83%89%E3%81%AE%E5%86%8D%E7%99%BA%E8%A1%8C%E3%82%92%E4%BE%9D%E9%A0%BC%E3%81%99%E3%82%8B
            'ログイン画面からパスワードの再発行を依頼する' => [
                uri_template('page://self/login#link=self:doRequestPasswordReset{?form*},self:goLogin', ['form' => self::form(['email' => 'alice@example.com'])]),
                Code::OK,
                '/login',
                [],
                'flow-customer-reset-password',
            ],
        ];
    }

    /**
     * Browsing and the part of the purchase a guest reaches
     *
     * @return array<string, StoryRow>
     */
    private static function guestPurchase(): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E8%A9%B3%E7%B4%B0%E3%81%8B%E3%82%89%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8A%E3%80%81%E3%82%AB%E3%83%BC%E3%83%88%E3%81%B8%E9%80%B2%E3%82%80
            '商品詳細から一覧に戻り、カートへ進む' => [
                uri_template('page://self/products#link=self:goProduct{?productCode},self:goProductList,self:goCart', ['productCode' => 'sample-001']),
                Code::OK,
                '/cart',
                [],
                'flow-customer-find-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%AE%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%B8%E9%80%B2%E3%82%80
            '注文手続きのログインから会員登録フォームへ進む' => [
                'page://self/shopping/login#link=self:goCustomerRegistration',
                Code::OK,
                '/entry',
                [],
                'flow-customer-register',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%A9%E3%81%86%E3%81%97%E3%82%92%E8%A1%8C%E3%81%8D%E6%9D%A5%E3%81%99%E3%82%8B
            'お届け先の画面どうしを行き来する' => [
                'page://self/shopping/shipping#link=self:goShoppingShippingEdit,self:goShoppingShipping,self:goShoppingShippingMultiple',
                Code::OK,
                '/shopping/shipping-multiple',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E7%B7%A8%E9%9B%86%E3%81%8B%E3%82%89%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B
            '複数お届け先の編集から一覧に戻る' => [
                'page://self/shopping/shipping-multiple-edit#link=self:goShoppingShippingMultiple',
                Code::OK,
                '/shopping/shipping-multiple',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%8B%E3%82%89%E6%96%B0%E3%81%97%E3%81%84%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%97%E3%80%81%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AB%E6%88%BB%E3%82%8B
            '複数お届け先から新しいお届け先を追加し、複数お届け先に戻る' => [
                uri_template('page://self/shopping/shipping-multiple#link=self:goShoppingShippingMultipleEdit,self:doAddMultipleShippingAddress{?form*}', ['form' => self::form(['name01' => '山田', 'name02' => '花子', 'postalCode' => '1500001', 'pref' => '13', 'addr01' => '渋谷区', 'addr02' => '神南1-1', 'phoneNumber' => '0312345678'])]),
                Code::OK,
                '/shopping/shipping-multiple',
                [],
                'flow-customer-purchase',
            ],
            '購入エラーからカートに戻る' => [
                'page://self/shopping/error#link=self:goCart',
                Code::OK,
                '/cart',
                [],
            ],
            '購入完了からトップに戻り、カートへ進む' => [
                'page://self/shopping/complete#link=self:goTop,self:goCart',
                Code::OK,
                '/cart',
                [],
            ],
            '購入完了からカートに戻る' => [
                'page://self/shopping/complete#link=self:goCart',
                Code::OK,
                '/cart',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E5%A4%89%E6%9B%B4%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E9%81%B8%E6%8A%9E%E3%81%AB%E6%88%BB%E3%82%8B
            'お届け先の変更からお届け先の選択に戻る' => [
                'page://self/shopping/shipping-edit#link=self:goShoppingShipping',
                Code::OK,
                '/shopping/shipping',
                [],
                'flow-customer-purchase',
            ],
        ];
    }

    /**
     * Stories an admin follows. Same row shape as followable().
     *
     * @return array<string, StoryRow>
     */
    public static function forAdmins(): array
    {
        return self::admin() + self::adminContentPublish() + self::adminShopConfiguration() + self::adminMaintenance() + self::adminOrders() + self::adminSystem() + self::adminOperations() + self::adminNavigation() + self::adminActions();
    }

    /** @return array<string, StoryRow> */
    private static function admin(): array
    {
        $product = 'page://self/admin/product{?productCode}#link=';
        $payment = 'page://self/admin/payment/payment{?paymentId}#link=';

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E6%9B%B4%E6%96%B0%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%81%8C%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '更新した商品が表示される' => [
                uri_template($product . 'self:doUpdateProduct{?form*}', [
                    'productCode' => 'admin-active-001',
                    'form' => self::form(['productCode' => 'admin-active-001', 'productName' => 'Story Product', 'price02' => '1500']),
                ]),
                Code::OK,
                '/admin/product',
                ['productCode' => 'admin-active-001'],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した商品が一覧から消える' => [
                uri_template($product . 'self:doDeleteProduct{?form*}', [
                    'productCode' => 'admin-active-001',
                    'form' => self::form(['productCode' => 'admin-active-001']),
                ]),
                Code::OK,
                '/admin/product-list',
                [],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%AE%E3%82%AF%E3%82%A8%E3%83%AA%E3%81%A7%20href%20%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8C%E5%9F%8B%E3%81%BE%E3%82%8B
            'リンクのクエリで href テンプレートが埋まる' => [
                uri_template('page://self/admin/class-name/class-name-list#link=self:goClassCategoryList{?classNameId}', ['classNameId' => 'cn-color']),
                Code::OK,
                '/admin/class-category/class-category-list',
                [],
                'flow-admin-define-variations',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=new%20%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%A7%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%81%AE%E6%A8%AA%E3%81%AB%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%81%8C%E4%B8%A6%E3%81%B6
            'new リンクで規格一覧の横に規格分類一覧が並ぶ' => [
                uri_template('page://self/admin/class-name/class-name-list#link=new:goClassCategoryList{?classNameId}', ['classNameId' => 'cn-color']),
                Code::OK,
                '/admin/class-name/class-name-list',
                ['goClassCategoryList.classNameId' => 'cn-color', 'goClassCategoryList.count' => 2],
                'flow-admin-define-variations',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%82%92%E5%89%8A%E9%99%A4%E3%81%97%E3%81%A6%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B
            '支払方法を削除して一覧に戻る' => [
                uri_template($payment . 'self:doDeletePayment{?form*}', ['paymentId' => 'pay-cod', 'form' => self::form(['paymentId' => 'pay-cod'])]),
                Code::OK,
                '/admin/payment/payment-list',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E6%9B%B4%E6%96%B0%E3%81%97%E3%81%9F%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%81%8C%E3%82%82%E3%81%86%E4%B8%80%E5%BA%A6%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '更新した支払方法がもう一度表示される' => [
                uri_template($payment . 'self:doUpdatePayment{?form*}', [
                    'paymentId' => 'pay-cod',
                    'form' => self::form(['paymentId' => 'pay-cod', 'paymentMethodName' => 'Story Pay', 'charge' => '100']),
                ]),
                Code::OK,
                '/admin/payment/payment',
                ['paymentId' => 'pay-cod'],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した配送方法が一覧から消える' => [
                uri_template('page://self/admin/delivery/delivery-list#link=self:doDeleteDelivery{?form*}', ['form' => self::form(['deliveryId' => 'del-yamato'])]),
                Code::OK,
                '/admin/delivery/delivery-list',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%9A%E3%83%BC%E3%82%B8%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '一覧からページを更新する' => [
                uri_template('page://self/admin/page/page-list#link=self:doUpdatePage{?form*}', ['form' => self::form(['pageId' => 'pg-company', 'pageName' => 'Story Page'])]),
                Code::OK,
                '/admin/page/page',
                [],
                'flow-admin-publish-page',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page,flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E3%82%92%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            'レイアウト一覧からレイアウトを開いて更新する' => [
                uri_template('page://self/admin/layout/layout-list#link=self:goLayout{?layoutId},self:doUpdateLayout{?form*}', [
                    'layoutId' => 'lo-pc-default',
                    'form' => self::form(['layoutId' => 'lo-pc-default', 'name' => 'Story Layout']),
                ]),
                Code::OK,
                '/admin/layout/layout-list',
                [],
                ['flow-admin-publish-page', 'flow-admin-edit-site-parts'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page,flow-admin-edit-site-parts&tagOnly=1&label=title&title=GET%20%E3%81%AE%E9%80%A3%E9%8E%96%E3%81%A7%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E4%B8%80%E8%A6%A7%E3%82%92%E5%9B%9E%E3%81%A3%E3%81%A6%E6%88%BB%E3%82%8B
            'GET の連鎖でレイアウト一覧を回って戻る' => [
                uri_template('page://self/admin/layout/layout-list#link=self:goLayout{?layoutId},self:goLayoutList,self:goLayout{?layoutId}', ['layoutId' => 'lo-pc-default']),
                Code::OK,
                '/admin/layout/layout',
                [],
                ['flow-admin-publish-page', 'flow-admin-edit-site-parts'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%AD%98%E5%9C%A8%E3%81%97%E3%81%AA%E3%81%84%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%81%A7%E9%81%B7%E7%A7%BB%E3%81%8C%E6%AD%A2%E3%81%BE%E3%82%8B
            '存在しない支払方法で遷移が止まる' => [
                uri_template('page://self/admin/payment/payment-list#link=self:goPayment{?paymentId},self:doDeletePayment{?form*}', [
                    'paymentId' => 'nope',
                    'form' => self::form(['paymentId' => 'pay-cod']),
                ]),
                Code::NOT_FOUND,
                '/admin/payment/payment',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E3%82%B9%E3%83%86%E3%83%BC%E3%82%BF%E3%82%B9%E3%81%AE%E4%B8%80%E6%8B%AC%E5%A4%89%E6%9B%B4%E3%81%A7%E3%81%99%E3%81%B9%E3%81%A6%E3%81%AE%E5%95%86%E5%93%81%E3%82%B3%E3%83%BC%E3%83%89%E3%82%92%E9%80%81%E3%82%8B
            'ステータスの一括変更ですべての商品コードを送る' => [
                'page://self/admin/product-list#link=self:doBulkUpdateProductStatus?' . http_build_query(
                    self::form(['productStatus' => '2']) + ['productCodes' => ['admin-active-001', 'admin-withdrawn-001']],
                ),
                Code::OK,
                '/admin/product-list',
                [],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E3%82%92%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '商品一覧から商品を開いて更新する' => [
                uri_template('page://self/admin/product-list#link=self:goProduct{?productCode},self:doUpdateProduct{?form*}', [
                    'productCode' => 'admin-active-001',
                    'form' => self::form(['productCode' => 'admin-active-001', 'productName' => 'Story Product', 'price02' => '1500']),
                ]),
                Code::OK,
                '/admin/product',
                ['productCode' => 'admin-active-001'],
                'flow-admin-publish-product',
            ],
        ];
    }

    /**
     * Content: news, pages, blocks and layouts
     *
     * @return array<string, StoryRow>
     */
    private static function adminContentPublish(): array
    {
        $news = 'page://self/admin/news/news-list#link=self:goNews{?newsId}';
        $block = 'page://self/admin/block/block{?blockId}#link=';

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '新着情報を一覧から開いて更新する' => [
                uri_template($news . ',self:doUpdateNews{?form*}', [
                    'newsId' => 'nw-welcome',
                    'form' => self::form(['newsTitle' => 'Story News', 'publishDate' => '2027-03-02 00:00:00', 'newsDescription' => 'Updated by a story.', 'linkMethod' => '0']),
                ]),
                Code::OK,
                '/admin/news/news',
                ['newsId' => 'nw-welcome'],
                'flow-admin-publish-news',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%9F%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%82%92%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            '一覧から開いた新着情報を削除する' => [
                uri_template($news . ',self:doDeleteNews{?form*}', ['newsId' => 'nw-welcome', 'form' => self::form([])]),
                Code::OK,
                '/admin/news/news-list',
                [],
                'flow-admin-publish-news',
            ],
            'ページを一覧から開き、また一覧を表示する' => [
                uri_template('page://self/admin/page/page-list#link=self:goPage{?pageId},self:goPageList', ['pageId' => 'pg-company']),
                Code::OK,
                '/admin/page/page-list',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除したページが一覧から消える' => [
                uri_template('page://self/admin/page/page-list#link=self:doDeletePage{?form*}', ['form' => self::form(['pageId' => 'pg-foo'])]),
                Code::OK,
                '/admin/page/page-list',
                [],
                'flow-admin-publish-page',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%81%A6%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B
            'ブロックを更新してブロック一覧に戻る' => [
                uri_template($block . 'self:doUpdateBlock{?form*}', [
                    'blockId' => 'bk-user',
                    'form' => self::form(['blockId' => 'bk-user', 'blockName' => 'Story Block', 'blockFileName' => 'story_block']),
                ]),
                Code::OK,
                '/admin/block/block-list',
                [],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除したブロックが一覧から消える' => [
                uri_template($block . 'self:doDeleteBlock{?form*}', ['blockId' => 'bk-user', 'form' => self::form(['blockId' => 'bk-user'])]),
                Code::OK,
                '/admin/block/block-list',
                [],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E7%89%B9%E5%AE%9A%E5%95%86%E5%8F%96%E5%BC%95%E6%B3%95%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '特定商取引法を更新する' => [
                uri_template('page://self/admin/trade-law#link=self:doUpdateTradeLaw{?form*}', [
                    'form' => self::form(['tradeLawBody' => "販売業者: Story Company\n所在地: Story City\n連絡先: 03-1234-5678"]),
                ]),
                Code::OK,
                '/admin/trade-law',
                [],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E3%83%9A%E3%83%BC%E3%82%B8%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%81%A8%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E3%81%AE%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            'ページを更新し、ブロックとレイアウトの一覧へ進む' => [
                uri_template('page://self/admin/page/page-list#link=self:doUpdatePage{?form*},self:goBlockList,self:goLayoutList', [
                    'form' => self::form(['pageId' => 'pg-company', 'pageName' => 'Story Page']),
                ]),
                Code::OK,
                '/admin/layout/layout-list',
                [],
                'flow-admin-publish-page',
            ],
        ];
    }

    /**
     * Shop settings
     *
     * @return array<string, StoryRow>
     */
    private static function adminShopConfiguration(): array
    {
        $calendar = 'page://self/admin/calendar#link=';

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E5%9F%BA%E6%9C%AC%E6%83%85%E5%A0%B1%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E3%82%82%E3%81%86%E4%B8%80%E5%BA%A6%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B
            '基本情報を更新し、もう一度表示する' => [
                uri_template('page://self/admin/base-info#link=self:doUpdateBaseInfo{?form*}', [
                    'form' => self::form([
                        'shopName' => 'Story Shop',
                        'shopKana' => 'ストーリーショップ',
                        'shopNameEng' => 'Story Shop',
                        'companyName' => 'Story Company',
                        'postalCode' => '1500001',
                        'pref' => '13',
                        'addr01' => '渋谷区',
                        'addr02' => '1-1',
                        'phoneNumber' => '0312345678',
                        'businessHour' => '10:00-18:00',
                        'shopEmail01' => 'shop@example.com',
                    ]),
                ]),
                Code::OK,
                '/admin/base-info',
                ['shopName' => 'Story Shop'],
                'flow-admin-open-shop',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop,flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%9F%BA%E6%9C%AC%E6%83%85%E5%A0%B1%E3%81%8B%E3%82%89%E4%B8%80%E8%A6%A7%E3%82%92%E7%B5%8C%E3%81%A6%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%81%B8%E9%80%B2%E3%82%80
            '基本情報から一覧を経て支払方法へ進む' => [
                uri_template('page://self/admin/base-info#link=self:goPaymentList,self:goPayment{?paymentId}', ['paymentId' => 'pay-cod']),
                Code::OK,
                '/admin/payment/payment',
                ['paymentId' => 'pay-cod'],
                ['flow-admin-open-shop', 'flow-admin-change-shop-terms'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%9F%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '一覧から開いた配送方法を更新する' => [
                uri_template('page://self/admin/delivery/delivery-list#link=self:goDelivery{?deliveryId},self:doUpdateDelivery{?form*}', [
                    'deliveryId' => 'del-yamato',
                    'form' => self::form(['deliveryId' => 'del-yamato', 'deliveryName' => 'Story Delivery', 'visible' => '1']),
                ]),
                Code::OK,
                '/admin/delivery/delivery',
                ['deliveryId' => 'del-yamato'],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E7%A8%8E%E7%8E%87%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した税率が一覧から消える' => [
                uri_template('page://self/admin/tax-rule/tax-rule-list#link=self:doDeleteTaxRule{?form*}', ['form' => self::form(['taxRuleId' => 'tax-8'])]),
                Code::OK,
                '/admin/tax-rule/tax-rule-list',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%96%B6%E6%A5%AD%E6%97%A5%E3%82%AB%E3%83%AC%E3%83%B3%E3%83%80%E3%83%BC%E3%81%AB%E4%BC%91%E6%97%A5%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B
            '営業日カレンダーに休日を追加する' => [
                uri_template($calendar . 'self:doCreateCalendarHoliday{?form*}', [
                    'form' => self::form(['operation' => 'create', 'title' => 'Story Holiday', 'holiday' => '2027-02-11']),
                ]),
                Code::OK,
                '/admin/calendar',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%96%B6%E6%A5%AD%E6%97%A5%E3%82%AB%E3%83%AC%E3%83%B3%E3%83%80%E3%83%BC%E3%81%AE%E4%BC%91%E6%97%A5%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '営業日カレンダーの休日を更新する' => [
                uri_template($calendar . 'self:doUpdateCalendar{?form*}', [
                    'form' => self::form(['operation' => 'update', 'calendarId' => '1', 'title' => 'Story Holiday', 'holiday' => '2027-02-12']),
                ]),
                Code::OK,
                '/admin/calendar',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E5%96%B6%E6%A5%AD%E6%97%A5%E3%82%AB%E3%83%AC%E3%83%B3%E3%83%80%E3%83%BC%E3%81%8B%E3%82%89%E4%BC%91%E6%97%A5%E3%82%92%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            '営業日カレンダーから休日を削除する' => [
                uri_template($calendar . 'self:doDeleteCalendarHoliday{?form*}', ['form' => self::form(['calendarId' => '1'])]),
                Code::OK,
                '/admin/calendar',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E5%9F%BA%E6%9C%AC%E6%83%85%E5%A0%B1%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%80%81%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%80%81%E7%A8%8E%E7%8E%87%E3%81%AE%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '基本情報を更新し、支払方法、配送方法、税率の一覧へ進む' => [
                uri_template('page://self/admin/base-info#link=self:doUpdateBaseInfo{?form*},self:goPaymentList,self:goDeliveryList,self:goTaxRuleList', [
                    'form' => self::form([
                        'shopName' => 'Story Shop',
                        'shopKana' => 'ストーリーショップ',
                        'shopNameEng' => 'Story Shop',
                        'companyName' => 'Story Company',
                        'postalCode' => '1500001',
                        'pref' => '13',
                        'addr01' => '渋谷区',
                        'addr02' => '1-1',
                        'phoneNumber' => '0312345678',
                        'businessHour' => '10:00-18:00',
                        'shopEmail01' => 'shop@example.com',
                        'shopEmail02' => 'shop@example.com',
                        'shopEmail03' => 'shop@example.com',
                        'shopEmail04' => 'shop@example.com',
                    ]),
                ]),
                Code::OK,
                '/admin/tax-rule/tax-rule-list',
                [],
                'flow-admin-open-shop',
            ],
        ];
    }

    /**
     * Admin maintenance of classes, categories, tags, mail templates and customers
     *
     * @return array<string, StoryRow>
     */
    private static function adminMaintenance(): array
    {
        $category = 'page://self/admin/category/category-list#link=self:goCategory{?categoryId}';
        $customerId = '0123456789abcdef0123456789abcdef';

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '一覧から規格を更新する' => [
                uri_template('page://self/admin/class-name/class-name-list#link=self:doUpdateClassName{?form*}', [
                    'form' => self::form(['classNameId' => 'cn-color', 'classNameLabel' => 'Story Color']),
                ]),
                Code::OK,
                '/admin/class-name/class-name-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E8%A6%8F%E6%A0%BC%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した規格が一覧から消える' => [
                uri_template('page://self/admin/class-name/class-name-list#link=self:doDeleteClassName{?form*}', ['form' => self::form(['classNameId' => 'cn-color'])]),
                Code::OK,
                '/admin/class-name/class-name-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations,flow-admin-organize-catalog&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%82%92%E9%96%8B%E3%81%8D%E3%80%81%E3%81%BE%E3%81%9F%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B
            '規格分類一覧を開き、また規格一覧を表示する' => [
                uri_template('page://self/admin/class-name/class-name-list#link=self:goClassCategoryList{?classNameId},self:goClassNameList', ['classNameId' => 'cn-color']),
                Code::OK,
                '/admin/class-name/class-name-list',
                [],
                ['flow-admin-define-variations', 'flow-admin-organize-catalog'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '一覧から規格分類を更新する' => [
                uri_template('page://self/admin/class-category/class-category-list{?classNameId}#link=self:doUpdateClassCategory{?form*}', [
                    'classNameId' => 'cn-color',
                    'form' => self::form(['classCategoryId' => 'cc-red', 'classCategoryName' => 'Story Red']),
                ]),
                Code::OK,
                '/admin/class-category/class-category-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した規格分類が一覧から消える' => [
                uri_template('page://self/admin/class-category/class-category-list{?classNameId}#link=self:doDeleteClassCategory{?form*}', [
                    'classNameId' => 'cn-color',
                    'form' => self::form(['classCategoryId' => 'cc-red']),
                ]),
                Code::OK,
                '/admin/class-category/class-category-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B
            '規格分類一覧から規格一覧に戻る' => [
                uri_template('page://self/admin/class-category/class-category-list{?classNameId}#link=self:goClassNameList', ['classNameId' => 'cn-color']),
                Code::OK,
                '/admin/class-name/class-name-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%82%92%E9%96%8B%E3%81%8F
            '一覧からカテゴリを開く' => [
                uri_template($category, ['categoryId' => 'cat-food']),
                Code::OK,
                '/admin/category/category',
                ['categoryId' => 'cat-food'],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%9F%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '一覧から開いたカテゴリを更新する' => [
                uri_template($category . ',self:doUpdateCategory{?form*}', [
                    'categoryId' => 'cat-food',
                    'form' => self::form(['categoryId' => 'cat-food', 'categoryName' => 'Story Food']),
                ]),
                Code::OK,
                '/admin/category/category',
                ['categoryId' => 'cat-food'],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%84%E3%81%9F%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%82%92%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            '一覧から開いたカテゴリを削除する' => [
                uri_template($category . ',self:doDeleteCategory{?form*}', ['categoryId' => 'cat-food', 'form' => self::form(['categoryId' => 'cat-food'])]),
                Code::OK,
                '/admin/category/category-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%82%92%E3%82%A8%E3%82%AF%E3%82%B9%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B
            'カテゴリをエクスポートする' => [
                'page://self/admin/category/category-list#link=self:goExportCategory',
                Code::OK,
                '/admin/category/csv',
                ['rowCount' => 2],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E3%82%BF%E3%82%B0%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除したタグが一覧から消える' => [
                uri_template('page://self/admin/tag/tag-list#link=self:doDeleteTag{?form*}', ['form' => self::form(['tagId' => 'tg-new'])]),
                Code::OK,
                '/admin/tag/tag-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title&title=%E3%83%A1%E3%83%BC%E3%83%AB%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%AE%E4%BB%B6%E5%90%8D%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            'メールテンプレートの件名を更新する' => [
                uri_template('page://self/admin/mail-template#link=self:doUpdateMailTemplate{?form*}', [
                    'form' => self::form(['mailTemplateId' => '1', 'mailSubject' => 'Story subject']),
                ]),
                Code::OK,
                '/admin/mail-template',
                [],
                'flow-admin-mail-customer',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E3%83%A1%E3%83%BC%E3%83%AB%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8C%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除したメールテンプレートが画面から消える' => [
                uri_template('page://self/admin/mail-template#link=self:doDeleteMailTemplate{?form*}', ['form' => self::form(['mailTemplateId' => '1'])]),
                Code::OK,
                '/admin/mail-template',
                [],
                'flow-admin-mail-customer',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E3%83%A1%E3%83%BC%E3%83%AB%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8B%E3%82%89%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            'メールテンプレートから支払方法一覧へ進む' => [
                'page://self/admin/mail-template#link=self:goPaymentList',
                Code::OK,
                '/admin/payment/payment-list',
                [],
                'flow-admin-open-shop',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%8D%E3%80%81%E3%81%BE%E3%81%9F%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B
            '会員を一覧から開き、また一覧を表示する' => [
                uri_template('page://self/admin/customer-list#link=self:goCustomer{?customerId},self:goCustomerList', ['customerId' => $customerId]),
                Code::OK,
                '/admin/customer-list',
                [],
                'flow-admin-manage-customer',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E3%81%AE%E7%99%BB%E9%8C%B2%E6%83%85%E5%A0%B1%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '会員の登録情報を更新する' => [
                uri_template('page://self/admin/customer{?customerId}#link=self:doUpdateCustomerProfile{?form*}', [
                    'customerId' => $customerId,
                    'form' => self::form(['customerId' => $customerId, 'email' => 'alice@example.com', 'name01' => '更新', 'name02' => '顧客', 'phoneNumber' => '0399998888']),
                ]),
                Code::OK,
                '/admin/customer',
                ['customerId' => $customerId],
                'flow-admin-manage-customer',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E4%BC%9A%E5%93%A1%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した会員が一覧から消える' => [
                uri_template('page://self/admin/customer-list#link=self:doDeleteCustomer{?form*}', ['form' => self::form(['customerId' => $customerId])]),
                Code::OK,
                '/admin/customer-list',
                [],
                'flow-admin-manage-customer',
            ],
            'お届け先の編集から会員一覧に戻る' => [
                uri_template('page://self/admin/customer-delivery-edit{?customerId}#link=self:goCustomerList', ['customerId' => $customerId]),
                Code::OK,
                '/admin/customer-list',
                [],
            ],
        ];
    }

    /**
     * Orders
     *
     * @return array<string, StoryRow>
     */
    private static function adminOrders(): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%20CSV%20%E3%81%8B%E3%82%89%E5%87%BA%E8%8D%B7%20CSV%20%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%8F%97%E6%B3%A8%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B
            '受注 CSV から出荷 CSV へ進み、受注一覧に戻る' => [
                'page://self/admin/order/export-order#link=self:goExportShipping,self:goOrderList',
                Code::OK,
                '/admin/order-list',
                [],
                'flow-admin-import-shipping',
            ],
            '帳票 PDF から受注一覧に戻る' => [
                'page://self/admin/order/order-pdf#link=self:goOrderList',
                Code::OK,
                '/admin/order-list',
                [],
            ],
        ];
    }

    /**
     * Admin sign-in and system operation
     *
     * @return array<string, StoryRow>
     */
    private static function adminSystem(): array
    {
        $members = 'page://self/admin/member-list#link=';
        $owner = 'shop-owner';

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E8%80%85%E3%81%8C%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%97%E3%80%812%20%E6%AE%B5%E9%9A%8E%E8%AA%8D%E8%A8%BC%E3%82%92%E6%B1%82%E3%82%81%E3%82%89%E3%82%8C%E3%82%8B
            '管理者がログインし、2 段階認証を求められる' => [
                uri_template('page://self/admin/login#link=self:doAdminLogin{?form*}', [
                    'form' => self::form(['loginId' => 'test-admin', 'password' => 'local-dev-admin-password']),
                ]),
                Code::OK,
                '/admin/two-factor-auth',
                [],
                'flow-admin-sign-in',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E8%80%85%E3%81%8C%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%97%E3%80%812%20%E6%AE%B5%E9%9A%8E%E8%AA%8D%E8%A8%BC%E3%82%92%E7%A2%BA%E3%81%8B%E3%82%81%E3%81%A6%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%AB%E7%9D%80%E3%81%8F
            '管理者がログインし、2 段階認証を確かめて管理画面トップに着く' => [
                uri_template('page://self/admin/login#link=self:doAdminLogin{?login*},self:doVerifyTwoFactorAuth{?verify*}', [
                    'login' => self::form(['loginId' => 'test-admin', 'password' => 'local-dev-admin-password']),
                    'verify' => self::form(['deviceToken' => '123456']),
                ]),
                Code::OK,
                '/admin/index',
                [],
                'flow-admin-sign-in',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=2%20%E6%AE%B5%E9%9A%8E%E8%AA%8D%E8%A8%BC%E3%82%92%E8%A8%AD%E5%AE%9A%E3%81%97%E3%80%81%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%8B%E3%82%89%E3%82%BB%E3%82%AD%E3%83%A5%E3%83%AA%E3%83%86%E3%82%A3%E8%A8%AD%E5%AE%9A%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '2 段階認証を設定し、ログイン履歴からセキュリティ設定を更新する' => [
                uri_template('page://self/admin/two-factor-auth-set#link=self:doSetTwoFactorAuth{?device*},self:goLoginHistoryList,self:goSecurity,self:doUpdateSecurity{?form*}', [
                    'device' => self::form(['deviceToken' => '123456']),
                    'form' => self::form([]),
                ]),
                Code::OK,
                '/admin/security',
                [],
                'flow-admin-secure-shop',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E8%80%85%E3%81%8C%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%AD%E3%82%B0%E3%82%A2%E3%82%A6%E3%83%88%E3%81%99%E3%82%8B
            '管理者が管理画面トップからログアウトする' => [
                uri_template('page://self/admin/index#link=self:doAdminLogout{?form*}', ['form' => self::form([])]),
                Code::OK,
                '/admin/login',
                [],
                'flow-admin-sign-in',
            ],
            '2 段階認証の画面からログインに戻る' => [
                'page://self/admin/two-factor-auth#link=self:goAdminLogin',
                Code::OK,
                '/admin/login',
                [],
            ],
            '2 段階認証の設定からログインに戻る' => [
                'page://self/admin/two-factor-auth-set#link=self:goAdminLogin',
                Code::OK,
                '/admin/login',
                [],
            ],
            '管理画面トップからメンバー一覧とメンバーへ進む' => [
                uri_template('page://self/admin/index#link=self:goMemberList,self:goMember{?loginId}', ['loginId' => $owner]),
                Code::OK,
                '/admin/member',
                ['loginId' => $owner],
            ],
            'メンバーを一覧から開き、また一覧を表示する' => [
                uri_template($members . 'self:goMember{?loginId},self:goMemberList', ['loginId' => $owner]),
                Code::OK,
                '/admin/member-list',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title&title=%E3%83%A1%E3%83%B3%E3%83%90%E3%83%BC%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%A8%A9%E9%99%90%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B
            'メンバー一覧から権限を変える' => [
                uri_template($members . 'self:doUpdateAuthorityRole{?form*}', ['form' => self::form(['loginId' => $owner, 'authority' => '0'])]),
                Code::OK,
                '/admin/authority-role',
                ['loginId' => $owner],
                'flow-admin-manage-staff',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%A1%E3%83%B3%E3%83%90%E3%83%BC%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '一覧からメンバーを更新する' => [
                uri_template($members . 'self:doUpdateMember{?form*}', ['form' => self::form(['loginId' => $owner, 'name' => 'Story Owner'])]),
                Code::OK,
                '/admin/member',
                ['loginId' => $owner],
                'flow-admin-manage-staff',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%A1%E3%83%B3%E3%83%90%E3%83%BC%E3%82%92%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            '一覧からメンバーを削除する' => [
                uri_template($members . 'self:doDeleteMember{?form*}', ['form' => self::form(['loginId' => $owner])]),
                Code::OK,
                '/admin/member',
                ['loginId' => $owner],
                'flow-admin-manage-staff',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%8B%E3%82%89%E3%82%BB%E3%82%AD%E3%83%A5%E3%83%AA%E3%83%86%E3%82%A3%E8%A8%AD%E5%AE%9A%E3%81%B8%E9%80%B2%E3%82%93%E3%81%A7%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            'ログイン履歴からセキュリティ設定へ進んで更新する' => [
                uri_template('page://self/admin/login-history#link=self:goSecurity,self:doUpdateSecurity{?form*}', ['form' => self::form([])]),
                Code::OK,
                '/admin/security',
                [],
                'flow-admin-secure-shop',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%83%A1%E3%83%B3%E3%83%86%E3%83%8A%E3%83%B3%E3%82%B9%E3%83%A2%E3%83%BC%E3%83%89%E3%82%92%E6%9C%89%E5%8A%B9%E3%81%AB%E3%81%99%E3%82%8B
            'メンテナンスモードを有効にする' => [
                uri_template('page://self/admin/content/maintenance#link=self:doToggleMaintenance{?form*}', ['form' => self::form(['enabled' => '1'])]),
                Code::OK,
                '/admin/content/maintenance',
                [],
                'flow-admin-maintain-site',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%82%AD%E3%83%A3%E3%83%83%E3%82%B7%E3%83%A5%E3%82%92%E6%B6%88%E3%81%99
            'キャッシュを消す' => [
                uri_template('page://self/admin/content/cache#link=self:doClearCache{?form*}', ['form' => self::form([])]),
                Code::OK,
                '/admin/content/cache',
                [],
                'flow-admin-maintain-site',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%82%AD%E3%83%A3%E3%83%83%E3%82%B7%E3%83%A5%E3%82%92%E6%B6%88%E3%81%97%E3%81%A6%E3%83%A1%E3%83%B3%E3%83%86%E3%83%8A%E3%83%B3%E3%82%B9%E7%94%BB%E9%9D%A2%E3%81%B8%E9%80%B2%E3%82%80
            'キャッシュを消してメンテナンス画面へ進む' => [
                uri_template('page://self/admin/content/cache#link=self:doClearCache{?form*},self:goMaintenance', ['form' => self::form([])]),
                Code::OK,
                '/admin/content/maintenance',
                [],
                'flow-admin-maintain-site',
            ],
        ];
    }

    /**
     * Templates, master data, CSV, content and products
     *
     * @return array<string, StoryRow>
     */
    private static function adminOperations(): array
    {
        $templates = 'page://self/admin/template/template-list#link=';
        $productClass = 'page://self/admin/product/product-class{?productCode}#link=';
        $product = ['productCode' => 'admin-active-001'];

        return [
            '管理画面トップからキャッシュ管理へ進む' => [
                'page://self/admin/index#link=self:goContentCache',
                Code::OK,
                '/admin/content/cache',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%96%8B%E3%81%8D%E3%80%81%E3%81%BE%E3%81%9F%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B
            '新着情報を一覧から開き、また一覧を表示する' => [
                uri_template('page://self/admin/news/news-list#link=self:goNews{?newsId},self:goNewsList', ['newsId' => 'nw-welcome']),
                Code::OK,
                '/admin/news/news-list',
                [],
                'flow-admin-publish-news',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=CSS%20%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            'CSS を更新する' => [
                uri_template('page://self/admin/content/css#link=self:doUpdateContentCss{?form*}', ['form' => self::form(['css' => 'body { color: red; }'])]),
                Code::OK,
                '/admin/content/css',
                [],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=JS%20%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            'JS を更新する' => [
                uri_template('page://self/admin/content/js#link=self:doUpdateContentJs{?form*}', ['form' => self::form(['js' => 'console.log(1);'])]),
                Code::OK,
                '/admin/content/js',
                [],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title&title=%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%82%92%E9%81%B8%E3%81%B3%E3%80%81%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E8%BF%BD%E5%8A%A0%E7%94%BB%E9%9D%A2%E3%82%92%E9%96%8B%E3%81%8F
            'テンプレートを選び、テンプレート追加画面を開く' => [
                uri_template($templates . 'self:doSelectTemplate{?form*},self:goTemplateInstall', ['form' => self::form(['templateId' => 'tp-default-sp'])]),
                Code::OK,
                '/admin/template/template-add',
                [],
                'flow-admin-change-design',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title&title=%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%82%92%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            '一覧からテンプレートを削除する' => [
                uri_template($templates . 'self:doDeleteTemplate{?form*}', ['form' => self::form(['templateId' => 'tp-default-sp'])]),
                Code::OK,
                '/admin/template/template-list',
                [],
                'flow-admin-change-design',
            ],
            'テンプレート追加からテンプレート一覧に戻る' => [
                'page://self/admin/template/template-add#link=self:goTemplateList',
                Code::OK,
                '/admin/template/template-list',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms,flow-admin-organize-catalog&tagOnly=1&label=title&title=%E3%83%9E%E3%82%B9%E3%82%BF%E3%83%87%E3%83%BC%E3%82%BF%E3%82%92%E9%81%B8%E3%82%93%E3%81%A7%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            'マスタデータを選んで更新する' => [
                uri_template('page://self/admin/master-data#link=self:doSelectMasterData{?select*},self:doUpdateMasterData{?update*}', [
                    'select' => self::form(['masterType' => 'tag']),
                    'update' => self::form(['masterType' => 'tag']),
                ]),
                Code::OK,
                '/admin/master-data',
                [],
                ['flow-admin-change-shop-terms', 'flow-admin-organize-catalog'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E3%82%A8%E3%82%AF%E3%82%B9%E3%83%9D%E3%83%BC%E3%83%88%E3%81%97%E3%81%9F%20CSV%20%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B
            'エクスポートした CSV から規格をインポートする' => [
                uri_template('page://self/admin/class-name/class-name-export#link=self:doImportClassNameCsv{?form*}', ['form' => self::form(['csv' => "規格名ID,規格名\r\ncn-color,Color\r\n"])]),
                Code::OK,
                '/admin/class-name/class-name-list',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E3%82%A8%E3%82%AF%E3%82%B9%E3%83%9D%E3%83%BC%E3%83%88%E3%81%97%E3%81%9F%20CSV%20%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B
            'エクスポートした CSV から規格分類をインポートする' => [
                uri_template('page://self/admin/class-category/class-category-export#link=self:doImportClassCategoryCsv{?form*}', ['form' => self::form(['csv' => "規格分類ID,規格ID,規格分類名\r\ncc-red,cn-color,Red\r\n"])]),
                Code::OK,
                '/admin/class-category/class-category-list',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%20CSV%20%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            '会員 CSV から規格 CSV へ進む' => [
                'page://self/admin/customer-csv#link=self:goExportClassName',
                Code::OK,
                '/admin/class-name/class-name-export',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            '商品一覧から商品 CSV へ進む' => [
                'page://self/admin/product-list#link=self:goExportProduct',
                Code::OK,
                '/admin/product-csv',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E8%A6%8F%E6%A0%BC%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E3%81%A8%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '商品規格の画面から商品と一覧へ進む' => [
                uri_template($productClass . 'self:goProduct{?productCode},self:goProductList', $product),
                Code::OK,
                '/admin/product-list',
                [],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations,flow-admin-publish-product&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E8%A6%8F%E6%A0%BC%E3%82%92%E7%99%BB%E9%8C%B2%E3%81%97%E3%80%81%E4%B8%80%E8%A6%A7%E3%82%92%E8%A1%A8%E7%A4%BA%E3%81%99%E3%82%8B
            '商品規格を登録し、一覧を表示する' => [
                uri_template($productClass . 'self:doRegisterProductClass{?form*},self:goProductList', $product + ['form' => self::form($product + ['price02' => '1000', 'stock' => '5'])]),
                Code::OK,
                '/admin/product-list',
                [],
                ['flow-admin-define-variations', 'flow-admin-publish-product'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E5%90%8D%E3%82%92%E4%BD%9C%E3%82%8A%E3%80%81%E5%95%86%E5%93%81%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E8%A8%AD%E5%AE%9A%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E8%A6%8F%E6%A0%BC%E3%82%92%E7%99%BB%E9%8C%B2%E3%81%99%E3%82%8B
            '規格名を作り、商品の画面から規格設定へ進み、規格を登録する' => [
                uri_template('page://self/admin/class-name/class-name-list#link=self:doCreateClassName{?name*},self:goProductList,self:goProduct{?productCode},self:goProductClass{?productCode},self:doRegisterProductClass{?form*}', [
                    'name' => self::form(['classNameLabel' => 'Story Class']),
                    'form' => self::form($product + ['price02' => '1000', 'stock' => '5']),
                ] + $product),
                Code::OK,
                '/admin/product/product-class',
                [],
                'flow-admin-define-variations',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E8%A8%AD%E5%AE%9A%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E8%A6%8F%E6%A0%BC%E3%82%92%E7%99%BB%E9%8C%B2%E3%81%99%E3%82%8B
            '商品の画面から規格設定へ進み、規格を登録する' => [
                uri_template('page://self/admin/product{?productCode}#link=self:goProductClass{?productCode},self:doRegisterProductClass{?form*}', $product + ['form' => self::form($product + ['price02' => '1000', 'stock' => '5'])]),
                Code::OK,
                '/admin/product/product-class',
                [],
                'flow-admin-define-variations',
            ],
        ];
    }

    /**
     * Admin navigation through the shop settings, content, CSV and security pages
     *
     * @return array<string, StoryRow>
     */
    private static function adminNavigation(): array
    {
        $top = 'page://self/admin/index#link=self:';

        return [
            '管理画面トップから基本情報へ進む' => [$top . 'goBaseInfo', Code::OK, '/admin/base-info', []],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page,flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップからブロック一覧へ進む' => [$top . 'goBlockList', Code::OK, '/admin/block/block-list', [], ['flow-admin-publish-page', 'flow-admin-edit-site-parts']],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから規格分類一覧へ進む' => [$top . 'goClassCategoryList', Code::OK, '/admin/class-category/class-category-list', [], 'flow-admin-define-variations'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから規格一覧へ進む' => [$top . 'goClassNameList', Code::OK, '/admin/class-name/class-name-list', [], 'flow-admin-organize-catalog'],
            '管理画面トップから会員一覧へ進む' => [$top . 'goCustomerList', Code::OK, '/admin/customer-list', []],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから配送方法一覧へ進む' => [$top . 'goDeliveryList', Code::OK, '/admin/delivery/delivery-list', [], 'flow-admin-open-shop'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page,flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップからレイアウト一覧へ進む' => [$top . 'goLayoutList', Code::OK, '/admin/layout/layout-list', [], ['flow-admin-publish-page', 'flow-admin-edit-site-parts']],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップからログイン履歴へ進む' => [$top . 'goLoginHistoryList', Code::OK, '/admin/login-history', [], 'flow-admin-secure-shop'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%83%A1%E3%83%BC%E3%83%AB%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップからメールテンプレート一覧へ進む' => [$top . 'goMailTemplateList', Code::OK, '/admin/mail-template', [], 'flow-admin-mail-customer'],
            '管理画面トップから新着情報一覧へ進む' => [$top . 'goNewsList', Code::OK, '/admin/news/news-list', []],
            '管理画面トップから受注一覧へ進む' => [$top . 'goOrderList', Code::OK, '/admin/order-list', []],
            '管理画面トップからページ一覧へ進む' => [$top . 'goPageList', Code::OK, '/admin/page/page-list', []],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから支払方法一覧へ進む' => [$top . 'goPaymentList', Code::OK, '/admin/payment/payment-list', [], 'flow-admin-open-shop'],
            '管理画面トップからプラグイン一覧へ進む' => [$top . 'goPluginList', Code::OK, '/admin/plugin-list', []],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから商品一覧へ進む' => [$top . 'goProductList', Code::OK, '/admin/product-list', [], 'flow-admin-publish-product'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%82%BF%E3%82%B0%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップからタグ一覧へ進む' => [$top . 'goTagList', Code::OK, '/admin/tag/tag-list', [], 'flow-admin-organize-catalog'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E7%A8%8E%E7%8E%87%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから税率一覧へ進む' => [$top . 'goTaxRuleList', Code::OK, '/admin/tax-rule/tax-rule-list', [], 'flow-admin-open-shop'],
            '管理画面トップからテンプレート一覧へ進む' => [$top . 'goTemplateList', Code::OK, '/admin/template/template-list', []],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E7%AE%A1%E7%90%86%E7%94%BB%E9%9D%A2%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E7%89%B9%E5%AE%9A%E5%95%86%E5%8F%96%E5%BC%95%E6%B3%95%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%B8%E9%80%B2%E3%82%80
            '管理画面トップから特定商取引法の画面へ進む' => [$top . 'goTradeLawList', Code::OK, '/admin/trade-law', [], 'flow-admin-edit-site-parts'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog,flow-admin-exchange-csv&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E4%B8%80%E8%A6%A7%E3%81%A8%E3%81%9D%E3%81%AE%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            '商品一覧からカテゴリ一覧とその CSV へ進む' => [
                'page://self/admin/product-list#link=self:goCategoryList,self:goExportCategory',
                Code::OK,
                '/admin/category/csv',
                [],
                ['flow-admin-organize-catalog', 'flow-admin-exchange-csv'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%81%AE%E7%B7%A8%E9%9B%86%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            'カテゴリの編集から商品一覧へ進む' => [
                'page://self/admin/category/edit#link=self:goProductList',
                Code::OK,
                '/admin/product-list',
                [],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%8F%97%E6%B3%A8%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            'カテゴリ一覧から受注 CSV へ進む' => [
                'page://self/admin/category/category-list#link=self:goExportOrder',
                Code::OK,
                '/admin/order/export-order',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            '規格一覧から規格分類 CSV へ進む' => [
                'page://self/admin/class-name/class-name-list#link=self:goExportClassCategory',
                Code::OK,
                '/admin/class-category/class-category-export',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            '受注一覧から会員 CSV へ進む' => [
                'page://self/admin/order-list#link=self:goExportCustomer',
                Code::OK,
                '/admin/customer-csv',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E8%A6%8F%E6%A0%BC%20CSV%20%E3%81%B8%E9%80%B2%E3%82%80
            '会員一覧から規格 CSV へ進む' => [
                'page://self/admin/customer-list#link=self:goExportClassName',
                Code::OK,
                '/admin/class-name/class-name-export',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop,flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%80%81%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%80%81%E7%A8%8E%E7%8E%87%E3%81%AE%E4%B8%80%E8%A6%A7%E3%82%92%E9%A0%86%E3%81%AB%E3%81%9F%E3%81%A9%E3%82%8A%E3%80%81%E5%96%B6%E6%A5%AD%E6%97%A5%E3%82%AB%E3%83%AC%E3%83%B3%E3%83%80%E3%83%BC%E3%81%B8%E9%80%B2%E3%82%80
            '支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む' => [
                'page://self/admin/payment/payment-list#link=self:goDeliveryList,self:goTaxRuleList,self:goCalendar',
                Code::OK,
                '/admin/calendar',
                [],
                ['flow-admin-open-shop', 'flow-admin-change-shop-terms'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page,flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%80%81%E3%83%9A%E3%83%BC%E3%82%B8%E3%80%81%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%80%81%E3%83%AC%E3%82%A4%E3%82%A2%E3%82%A6%E3%83%88%E3%81%AE%E4%B8%80%E8%A6%A7%E3%82%92%E9%A0%86%E3%81%AB%E3%81%9F%E3%81%A9%E3%82%8B
            '新着情報、ページ、ブロック、レイアウトの一覧を順にたどる' => [
                'page://self/admin/news/news-list#link=self:goPageList,self:goBlockList,self:goLayoutList',
                Code::OK,
                '/admin/layout/layout-list',
                [],
                ['flow-admin-publish-page', 'flow-admin-edit-site-parts'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E7%89%B9%E5%AE%9A%E5%95%86%E5%8F%96%E5%BC%95%E6%B3%95%E3%81%8B%E3%82%89%20CSS%20%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%A8%20JS%20%E3%81%AE%E7%94%BB%E9%9D%A2%E3%81%B8%E9%80%B2%E3%82%80
            '特定商取引法から CSS の画面と JS の画面へ進む' => [
                'page://self/admin/trade-law#link=self:goContentCss,self:goContentJs',
                Code::OK,
                '/admin/content/js',
                [],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title&title=%E3%82%AD%E3%83%A3%E3%83%83%E3%82%B7%E3%83%A5%E7%AE%A1%E7%90%86%E3%81%8B%E3%82%89%E3%83%A1%E3%83%B3%E3%83%86%E3%83%8A%E3%83%B3%E3%82%B9%E3%81%A8%E3%82%B7%E3%82%B9%E3%83%86%E3%83%A0%E6%83%85%E5%A0%B1%E3%81%B8%E9%80%B2%E3%82%80
            'キャッシュ管理からメンテナンスとシステム情報へ進む' => [
                'page://self/admin/content/cache#link=self:goMaintenance,self:goSystemInfo',
                Code::OK,
                '/admin/system',
                [],
                'flow-admin-maintain-site',
            ],
            'セキュリティ設定から 2 段階認証の設定へ進み、2 段階認証の画面に戻る' => [
                'page://self/admin/security#link=self:goTwoFactorAuthSet,self:goTwoFactorAuth',
                Code::OK,
                '/admin/two-factor-auth',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E6%A8%A9%E9%99%90%E3%81%8B%E3%82%89%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E5%B1%A5%E6%AD%B4%E3%81%B8%E9%80%B2%E3%82%80
            '権限からログイン履歴へ進む' => [
                'page://self/admin/authority-role#link=self:goLoginHistoryList',
                Code::OK,
                '/admin/login-history',
                [],
                'flow-admin-secure-shop',
            ],
        ];
    }

    /**
     * Shop settings, plugins, templates, CSV and system operation
     *
     * @return array<string, StoryRow>
     */
    private static function adminActions(): array
    {
        $plugin = self::form(['pluginCode' => 'Sample/DisabledPlugin']);

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E3%82%BF%E3%82%B0%E3%81%AE%E4%B8%A6%E3%81%B3%E9%A0%86%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B
            'タグの並び順を変える' => [
                uri_template('page://self/admin/tag/tag-list#link=self:doSortNoMove{?form*}', ['form' => self::form(['masterType' => 'tag', 'rowId' => 'tg-new', 'sortNo' => '2'])]),
                Code::OK,
                '/admin/sort-no-move',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%A7%E9%9D%9E%E8%A1%A8%E7%A4%BA%E3%81%AB%E3%81%99%E3%82%8B
            '配送方法を一覧で非表示にする' => [
                uri_template('page://self/admin/delivery/delivery-list#link=self:doToggleVisible{?form*}', ['form' => self::form(['masterType' => 'delivery', 'rowId' => 'del-yamato', 'visible' => '0'])]),
                Code::OK,
                '/admin/toggle-visible',
                [],
                'flow-admin-change-shop-terms',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations,flow-admin-organize-catalog&tagOnly=1&label=title&title=%E8%A6%8F%E6%A0%BC%E3%81%AB%E8%A6%8F%E6%A0%BC%E5%88%86%E9%A1%9E%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B
            '規格に規格分類を追加する' => [
                uri_template('page://self/admin/class-category/class-category-list#link=self:doCreateClassCategory{?form*}', ['form' => self::form(['classNameId' => 'cn-color', 'classCategoryName' => 'Blue'])]),
                Code::OK,
                '/admin/class-category/class-category-list',
                [],
                ['flow-admin-define-variations', 'flow-admin-organize-catalog'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=CSV%20%E3%81%8B%E3%82%89%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B
            'CSV からカテゴリをインポートする' => [
                uri_template('page://self/admin/category/category-list#link=self:doImportCategoryCsv{?form*}', ['form' => self::form(['csv' => "categoryId,categoryName\r\ncat-story,Story\r\n"])]),
                Code::OK,
                '/admin/category/category-list',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%20CSV%20%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%95%86%E5%93%81%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B
            '商品一覧から商品 CSV へ進み、商品をインポートする' => [
                uri_template('page://self/admin/product-list#link=self:goExportProduct,self:doImportProductCsv{?form*}', ['form' => self::form(['csv' => "productCode,productName,price02\r\nstory-csv-001,Story CSV Product,1200\r\n"])]),
                Code::OK,
                '/admin/product-list',
                [],
                'flow-admin-exchange-csv',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title&title=%E3%83%97%E3%83%A9%E3%82%B0%E3%82%A4%E3%83%B3%E3%82%92%E6%9C%89%E5%8A%B9%E3%81%AB%E3%81%99%E3%82%8B
            'プラグインを有効にする' => [
                uri_template('page://self/admin/plugin-list#link=self:doEnablePlugin{?form*}', ['form' => $plugin]),
                Code::OK,
                '/admin/plugin-enable',
                [],
                'flow-admin-extend-with-plugin',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title&title=%E3%83%97%E3%83%A9%E3%82%B0%E3%82%A4%E3%83%B3%E3%82%92%E7%84%A1%E5%8A%B9%E3%81%AB%E3%81%99%E3%82%8B
            'プラグインを無効にする' => [
                uri_template('page://self/admin/plugin-list#link=self:doDisablePlugin{?form*}', ['form' => $plugin]),
                Code::OK,
                '/admin/plugin-disable',
                [],
                'flow-admin-extend-with-plugin',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title&title=%E3%83%97%E3%83%A9%E3%82%B0%E3%82%A4%E3%83%B3%E3%82%92%E3%82%A2%E3%83%B3%E3%82%A4%E3%83%B3%E3%82%B9%E3%83%88%E3%83%BC%E3%83%AB%E3%81%99%E3%82%8B
            'プラグインをアンインストールする' => [
                uri_template('page://self/admin/plugin-list#link=self:doUninstallPlugin{?form*}', ['form' => $plugin]),
                Code::OK,
                '/admin/plugin',
                [],
                'flow-admin-extend-with-plugin',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title&title=%E5%87%BA%E8%8D%B7%20CSV%20%E3%82%92%E3%82%A4%E3%83%B3%E3%83%9D%E3%83%BC%E3%83%88%E3%81%99%E3%82%8B
            '出荷 CSV をインポートする' => [
                uri_template('page://self/admin/order/export-shipping#link=self:doImportShippingCsv{?form*}', ['form' => self::form(['csv' => "shippingId,trackingNumber\r\n"])]),
                Code::OK,
                '/admin/order/import-shipping',
                [],
                'flow-admin-import-shipping',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E5%87%BA%E8%8D%B7%20CSV%20%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%87%BA%E8%8D%B7%E7%B5%90%E6%9E%9C%E3%82%92%E5%8F%96%E3%82%8A%E8%BE%BC%E3%82%80
            '受注一覧から出荷 CSV へ進み、出荷結果を取り込む' => [
                uri_template('page://self/admin/order-list#link=self:goExportShipping,self:doImportShippingCsv{?form*}', ['form' => self::form(['csv' => "shippingId,trackingNumber\r\n"])]),
                Code::OK,
                '/admin/order/import-shipping',
                [],
                'flow-admin-import-shipping',
            ],
        ];
    }

    /**
     * Admin stories that read and change the order the Fake fixtures hold. Same row shape as followable().
     *
     * @return array<string, StoryRow>
     */
    public static function forAdminOrders(): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%81%B8%E3%82%93%E3%81%A7%E7%B7%A8%E9%9B%86%E3%81%97%E3%80%81%E3%82%B9%E3%83%86%E3%83%BC%E3%82%BF%E3%82%B9%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B
            '受注を一覧から選んで編集し、ステータスを変える' => [
                uri_template('page://self/admin/order-list#link=self:goOrder{?orderNo},self:doUpdateOrder{?update*},self:doUpdateOrderStatus{?status*}', [
                    'orderNo' => self::PAST_ORDER,
                    'update' => self::form(['orderNo' => self::PAST_ORDER, 'discount' => 100]),
                    'status' => self::form(['orderNo' => self::PAST_ORDER, 'orderStatus' => 5]),
                ]),
                Code::OK,
                '/admin/order-status',
                [],
                'flow-admin-fulfill-order',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order,flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%82%92%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E7%B7%A8%E9%9B%86%E7%94%BB%E9%9D%A2%E3%81%A7%E9%96%8B%E3%81%84%E3%81%A6%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '受注を一覧から編集画面で開いて更新する' => [
                uri_template('page://self/admin/order-list#link=self:goOrderEdit{?orderNo},self:doUpdateOrder{?update*}', [
                    'orderNo' => self::PAST_ORDER,
                    'update' => self::form(['orderNo' => self::PAST_ORDER, 'discount' => 100]),
                ]),
                Code::OK,
                '/admin/order',
                [],
                ['flow-admin-create-order', 'flow-admin-fulfill-order'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order&tagOnly=1&label=title&title=%E7%A9%BA%E3%81%AE%E7%B7%A8%E9%9B%86%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%81%AE%E5%8F%97%E6%B3%A8%E4%BD%9C%E6%88%90%E3%81%AF%E3%80%81%E6%98%8E%E7%B4%B0%E3%81%8C%E4%B8%8D%E5%AE%8C%E5%85%A8%E3%81%AA%E3%81%AE%E3%81%A7%E6%96%AD%E3%82%89%E3%82%8C%E3%82%8B
            '空の編集画面からの受注作成は、明細が不完全なので断られる' => [
                'page://self/admin/order-list#link=self:goOrderEdit,self:doCreateOrder?' . http_build_query(self::form([
                    'customerId' => self::MEMBER_CUSTOMER,
                    'paymentMethodId' => '2',
                    'orderItems' => [['productCode' => 'sample-001']],
                ])),
                Code::BAD_REQUEST,
                '/admin/order/create',
                ['message' => 'orderItems'],
                'flow-admin-create-order',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order,flow-admin-mail-customer,flow-admin-exchange-csv&tagOnly=1&label=title&title=%E9%80%81%E3%82%8A%E7%8A%B6%E7%95%AA%E5%8F%B7%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%80%81%E5%8F%97%E6%B3%A8%E3%83%A1%E3%83%BC%E3%83%AB%E3%82%92%E4%BD%9C%E3%81%A3%E3%81%A6%E7%A2%BA%E8%AA%8D%E3%81%97%E3%80%81%E9%80%81%E3%82%8B
            '送り状番号を更新し、受注メールを作って確認し、送る' => [
                uri_template('page://self/admin/order{?orderNo}#link=self:doUpdateTrackingNumber{?tracking*},self:goOrderMail{?orderNo},self:goOrderMailConfirm{?orderNo},self:doSendOrderMail{?mail*},self:goExportOrder', [
                    'orderNo' => self::PAST_ORDER,
                    'tracking' => self::form(['orderNo' => self::PAST_ORDER, 'trackingNumber' => 'TRK0001']),
                    'mail' => self::form(['orderNo' => self::PAST_ORDER]),
                ]),
                Code::OK,
                '/admin/order/export-order',
                [],
                ['flow-admin-fulfill-order', 'flow-admin-mail-customer', 'flow-admin-exchange-csv'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E5%B8%B3%E7%A5%A8%20PDF%20%E3%82%92%E8%A6%81%E6%B1%82%E3%81%99%E3%82%8B%E3%81%A8%E3%80%81%E6%9C%AA%E5%AE%9F%E8%A3%85%EF%BC%88501%EF%BC%89%E3%81%8C%E8%BF%94%E3%82%8B
            '受注ページから帳票 PDF を要求すると、未実装（501）が返る' => [
                uri_template('page://self/admin/order{?orderNo}#link=self:goExportOrderPdf{?orderNo}', ['orderNo' => self::PAST_ORDER]),
                501, // the PDF renderer is not implemented
                '/admin/order/export-order-pdf',
                [],
                'flow-admin-fulfill-order',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E5%87%BA%E8%8D%B7%E9%80%9A%E7%9F%A5%E3%82%92%E9%80%81%E3%82%8B
            '受注ページから出荷通知を送る' => [
                uri_template('page://self/admin/order{?orderNo}#link=self:doSendShippingNotifyMail{?form*}', [
                    'orderNo' => self::PAST_ORDER,
                    'form' => self::form(['orderNo' => self::PAST_ORDER]),
                ]),
                Code::OK,
                '/admin/order/shipping-notify-mail',
                [],
                'flow-admin-fulfill-order',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E5%8F%97%E6%B3%A8%E3%81%AE%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%99%E3%82%8B
            '受注のお届け先を更新する' => [
                uri_template('page://self/admin/order{?orderNo}#link=self:goOrderShippingAddress{?orderNo},self:doUpdateOrderShippingAddress{?form*}', [
                    'orderNo' => self::PAST_ORDER,
                    'form' => self::form(['orderNo' => self::PAST_ORDER, 'name01' => '山田', 'name02' => '太郎', 'postalCode' => '1500001', 'pref' => '13', 'addr01' => '渋谷区', 'addr02' => '神宮前1-1-1', 'phoneNumber' => '0312345678']),
                ]),
                Code::OK,
                '/admin/order/shipping-address',
                [],
                'flow-admin-fulfill-order',
            ],
        ];
    }

    /**
     * Stories a signed-in customer follows, run with StoryModule::MEMBER_ID. Same row shape as followable(), but not part
     * of it: followable() runs as a guest.
     *
     * @return array<string, StoryRow>
     */
    public static function forMembers(): array
    {
        return self::memberAccount() + self::memberAddresses() + self::memberPurchase();
    }

    /**
     * Stories of a customer who has ordered before, run with StoryModule::BUYER_ID.
     *
     * The Fake order history belongs to this customer, who has no profile, so the dashboard is out of reach.
     *
     * @return array<string, StoryRow>
     */
    public static function forBuyers(): array
    {
        $order = self::PAST_ORDER;

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E5%B1%A5%E6%AD%B4%E3%81%8B%E3%82%89%E9%81%8E%E5%8E%BB%E3%81%AE%E6%B3%A8%E6%96%87%E3%82%92%E9%96%8B%E3%81%8F
            '注文履歴から過去の注文を開く' => [
                uri_template('page://self/mypage/order-history#link=self:goMypageHistory{?orderNo}', ['orderNo' => $order]),
                Code::OK,
                '/mypage/history',
                ['orderNo' => $order],
                'flow-customer-reorder',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title&title=%E9%81%8E%E5%8E%BB%E3%81%AE%E6%B3%A8%E6%96%87%E3%81%8B%E3%82%89%E3%81%9D%E3%81%AE%E5%95%86%E5%93%81%E3%81%B8%E9%80%B2%E3%82%80
            '過去の注文からその商品へ進む' => [
                uri_template('page://self/mypage/history{?orderNo}#link=self:goProduct{?productCode}', ['orderNo' => $order, 'productCode' => 'sample-001']),
                Code::OK,
                '/product',
                ['productCode' => 'sample-001'],
                'flow-customer-find-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title&title=%E9%81%8E%E5%8E%BB%E3%81%AE%E6%B3%A8%E6%96%87%E3%82%92%E8%B2%B7%E3%81%84%E7%9B%B4%E3%81%99
            '過去の注文を買い直す' => [
                uri_template('page://self/mypage/history{?orderNo}#link=self:doReorder{?form*}', ['orderNo' => $order, 'form' => self::form(['orderNo' => $order])]),
                Code::OK,
                '/cart',
                [],
                'flow-customer-reorder',
            ],
        ];
    }

    /**
     * The dashboard, the profile, the favorites and the withdrawal
     *
     * @return array<string, StoryRow>
     */
    private static function memberAccount(): array
    {
        $profile = self::form([
            'email' => 'alice@example.com',
            'name01' => '山田',
            'name02' => 'アリス',
            'kana01' => 'ヤマダ',
            'kana02' => 'アリス',
            'phoneNumber' => '0312345678',
            'postalCode' => '1500001',
            'pref' => '13',
            'addr01' => '渋谷区',
            'addr02' => '神南1-1',
        ]);
        $favorite = self::form(['productCode' => 'sample-001']);

        return [
            'マイページから注文履歴へ進む' => [
                'page://self/mypage#link=self:goOrderHistory',
                Code::OK,
                '/mypage/order-history',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title&title=%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E5%95%86%E5%93%81%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%82%80
            'マイページから商品一覧へ進む' => [
                'page://self/mypage#link=self:goProductList',
                Code::OK,
                '/products',
                [],
                'flow-customer-find-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-change-profile&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E6%83%85%E5%A0%B1%E3%82%92%E5%A4%89%E6%9B%B4%E3%81%97%E3%81%A6%E5%AE%8C%E4%BA%86%E7%94%BB%E9%9D%A2%E3%81%AB%E7%9D%80%E3%81%8D%E3%80%81%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%AB%E6%88%BB%E3%82%8B
            '会員情報を変更して完了画面に着き、マイページに戻る' => [
                uri_template('page://self/mypage#link=self:goMypageChange,self:doUpdateCustomer{?form*},self:goMypageChangeComplete,self:goMypage', ['form' => $profile]),
                Code::OK,
                '/mypage',
                [],
                'flow-customer-change-profile',
            ],
            '会員情報変更画面からマイページに戻る' => [
                'page://self/mypage/change#link=self:goMypage',
                Code::OK,
                '/mypage',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title&title=%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E4%B8%80%E8%A6%A7%E3%81%A7%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%97%E3%81%A6%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            'お気に入り一覧でお気に入りを追加して削除する' => [
                uri_template('page://self/mypage#link=self:goFavoriteList,self:doAddFavorite{?favorite*},self:doRemoveFavorite{?favorite*}', ['favorite' => $favorite]),
                Code::OK,
                '/mypage/favorite-list',
                [],
                'flow-customer-favorite',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title&title=%E9%80%80%E4%BC%9A%E3%82%92%E7%A2%BA%E8%AA%8D%E3%81%97%E3%81%A6%E5%AE%8C%E4%BA%86%E3%81%99%E3%82%8B
            '退会を確認して完了する' => [
                uri_template('page://self/mypage#link=self:goMypageWithdraw,self:goMypageWithdrawConfirm,self:doWithdrawCustomer{?form*}', ['form' => self::form([])]),
                Code::OK,
                '/mypage/withdraw-complete',
                [],
                'flow-customer-withdraw',
            ],
            '退会確認からマイページに戻る' => [
                'page://self/mypage/withdraw-confirm#link=self:goMypage',
                Code::OK,
                '/mypage',
                [],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title&title=%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E9%80%80%E4%BC%9A%E3%81%B8%E9%80%B2%E3%82%80
            'お気に入り一覧から退会へ進む' => [
                'page://self/mypage/favorite-list#link=self:goMypageWithdraw',
                Code::OK,
                '/mypage/withdraw',
                [],
                'flow-customer-withdraw',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title&title=%E5%95%86%E5%93%81%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%A7%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E3%81%AB%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B
            '商品ページでお気に入りに追加する' => [
                uri_template('page://self/product{?productCode}#link=self:doAddFavorite{?favorite*}', ['productCode' => 'sample-001', 'favorite' => $favorite]),
                Code::OK,
                '/mypage/favorite-list',
                [],
                'flow-customer-favorite',
            ],
        ];
    }

    /**
     * The address book
     *
     * @return array<string, StoryRow>
     */
    private static function memberAddresses(): array
    {
        $address = ['name01' => '山田', 'name02' => '花子', 'postalCode' => '1500001', 'pref' => '13', 'addr01' => '渋谷区', 'addr02' => '神南1-1', 'phoneNumber' => '0312345678'];

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E6%83%85%E5%A0%B1%E5%A4%89%E6%9B%B4%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B
            '会員情報変更からお届け先一覧へ進み、お届け先を追加する' => [
                uri_template(
                    'page://self/mypage/change-complete#link=self:goCustomerAddressList,self:doCreateCustomerAddress{?form*}',
                    ['form' => self::form($address)],
                ),
                Code::OK,
                '/mypage/address-list',
                [],
                'flow-customer-manage-address',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%A7%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E6%9B%B4%E6%96%B0%E3%81%97%E3%81%A6%E5%89%8A%E9%99%A4%E3%81%99%E3%82%8B
            'お届け先一覧でお届け先を更新して削除する' => [
                uri_template(
                    'page://self/mypage/address-list#link=self:doUpdateCustomerAddress{?update*},self:doDeleteCustomerAddress{?delete*}',
                    ['update' => self::form(['addressId' => self::MEMBER_ADDRESS, 'addr01' => '港区']), 'delete' => self::form(['addressId' => self::MEMBER_ADDRESS])],
                ),
                Code::OK,
                '/mypage/address-list',
                [],
                'flow-customer-manage-address',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E7%94%BB%E9%9D%A2%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%AB%E6%88%BB%E3%82%8B
            'お届け先画面からお届け先一覧に戻る' => [
                uri_template('page://self/mypage/address{?addressId}#link=self:goCustomerAddressList', ['addressId' => self::MEMBER_ADDRESS]),
                Code::OK,
                '/mypage/address-list',
                [],
                'flow-customer-manage-address',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%82%92%E7%B5%8C%E3%81%A6%E3%81%8A%E6%B0%97%E3%81%AB%E5%85%A5%E3%82%8A%E3%81%B8%E9%80%B2%E3%82%80
            'お届け先一覧からマイページを経てお気に入りへ進む' => [
                'page://self/mypage/address-list#link=self:goMypage,self:goFavoriteList',
                Code::OK,
                '/mypage/favorite-list',
                [],
                'flow-customer-favorite',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title&title=%E4%BC%9A%E5%93%A1%E3%83%88%E3%83%83%E3%83%97%E3%81%8B%E3%82%89%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E4%B8%80%E8%A6%A7%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B
            '会員トップからお届け先一覧へ進み、お届け先を追加する' => [
                uri_template(
                    'page://self/mypage#link=self:goCustomerAddressList,self:doCreateCustomerAddress{?form*}',
                    ['form' => self::form($address)],
                ),
                Code::OK,
                '/mypage/address-list',
                [],
                'flow-customer-manage-address',
            ],
        ];
    }

    /**
     * The cart and the checkout of a signed-in customer
     *
     * @return array<string, StoryRow>
     */
    private static function memberPurchase(): array
    {
        $item = self::form(['productCode' => 'sample-001', 'quantity' => '1']);
        $confirm = self::form(['preOrderId' => self::PRE_ORDER, 'payment' => '2']);
        $checkout = self::form(['preOrderId' => self::PRE_ORDER]);
        $checkoutChain = 'page://self/mypage#link=self:goCart,self:goCheckoutEntry,self:doConfirmOrder{?confirm*},self:doCheckout{?checkout*}';
        $entry = 'page://self/cart#link=self:goCheckoutEntry,';

        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E3%82%AB%E3%83%BC%E3%83%88%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E5%95%86%E5%93%81%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B
            'マイページからカートへ進み、商品を追加する' => [
                uri_template('page://self/mypage#link=self:goCart,self:doAddCartItem{?item*}', ['item' => $item]),
                Code::OK,
                '/cart',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AE%E6%95%B0%E9%87%8F%E3%82%92%E5%A4%89%E3%81%88%E3%82%8B
            'カートの数量を変える' => [
                uri_template('page://self/cart#link=self:doUpdateCartItemQuantity{?form*}', ['form' => self::form(['productCode' => 'sample-001', 'quantity' => '2'])]),
                Code::OK,
                '/cart',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%82%AB%E3%83%BC%E3%83%88%E3%81%AB%E5%95%86%E5%93%81%E3%82%92%E5%85%A5%E3%82%8C%E3%81%A6%E5%A4%96%E3%81%99
            'カートに商品を入れて外す' => [
                uri_template('page://self/cart#link=self:doAddCartItem{?item*},self:doRemoveCartItem{?remove*}', ['item' => $item, 'remove' => self::form(['productCode' => 'sample-001'])]),
                Code::OK,
                '/cart',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%A7%E6%B3%A8%E6%96%87%E3%82%92%E7%A2%BA%E8%AA%8D%E3%81%97%E3%81%A6%E7%A2%BA%E5%AE%9A%E3%81%99%E3%82%8B
            '注文手続きで注文を確認して確定する' => [
                uri_template($checkoutChain, ['confirm' => $confirm, 'checkout' => $checkout]),
                Code::OK,
                '/shopping/complete',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E8%B3%BC%E5%85%A5%E5%AE%8C%E4%BA%86%E3%81%8B%E3%82%89%E3%83%9E%E3%82%A4%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%B8%E9%80%B2%E3%82%80
            '購入完了からマイページへ進む' => [
                uri_template($checkoutChain . ',self:goMypage', ['confirm' => $confirm, 'checkout' => $checkout]),
                Code::OK,
                '/mypage',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%A7%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E9%81%B8%E3%81%B6
            '注文手続きでお届け先を選ぶ' => [
                uri_template($entry . 'self:goShoppingShipping,self:doSelectShippingAddress{?form*}', ['form' => self::form(['shippingAddressId' => self::MEMBER_ADDRESS])]),
                Code::OK,
                '/shopping',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%A7%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%82%92%E7%B7%A8%E9%9B%86%E3%81%99%E3%82%8B
            '注文手続きでお届け先を編集する' => [
                uri_template($entry . 'self:goShoppingShippingEdit,self:doUpdateShippingAddress{?form*}', ['form' => self::form(['name01' => '山田', 'name02' => '花子', 'postalCode' => '1500001', 'pref' => '13', 'addr01' => '渋谷区', 'addr02' => '神南1-1', 'phoneNumber' => '0312345678'])]),
                Code::OK,
                '/shopping',
                [],
                'flow-customer-purchase',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E9%81%B8%E6%8A%9E%E3%81%8B%E3%82%89%E8%A4%87%E6%95%B0%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%B8%E9%80%B2%E3%81%BF%E3%80%81%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%AB%E6%88%BB%E3%82%8B
            'お届け先の選択から複数お届け先へ進み、注文手続きに戻る' => [
                $entry . 'self:goShoppingShipping,self:goShoppingShippingMultiple,self:goShopping',
                Code::OK,
                '/shopping',
                [],
                'flow-customer-purchase',
            ],
            'ログインした会員の注文手続きがエラー画面で終わり、カートに戻る' => [
                'page://self/shopping#link=self:goShoppingError,self:goCart',
                Code::OK,
                '/cart',
                [],
            ],
        ];
    }

    /**
     * The URI, the exception that stops the story, then the `flow-*` user story the row tries to walk.
     *
     * @return array<string, array{string, class-string<\Throwable>, string|list<string>}>
     */
    public static function unfollowable(): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title&title=%E3%83%88%E3%83%83%E3%83%97%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%AB%E3%81%AF%E9%80%81%E4%BF%A1%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%8C%E3%81%AA%E3%81%84
            'トップページには送信リンクがない' => [
                uri_template('page://self/#link=self:doSubmitContact{?form*}', ['form' => self::form(self::inquiry())]),
                LinkRelException::class,
                'flow-customer-inquiry',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E3%82%B9%E3%83%88%E3%83%BC%E3%83%AA%E3%83%BC%E4%B8%AD%E3%81%AB%E4%BD%9C%E3%81%A3%E3%81%9F%20ID%20%E3%81%AF%20URI%20%E3%81%AB%E5%85%A5%E3%82%89%E3%81%AA%E3%81%84
            'ストーリー中に作った ID は URI に入らない' => [
                uri_template('page://self/admin/news/news-list#link=self:doUpdateNews{?form*}', ['form' => self::form(['newsTitle' => 'Unreachable'])]),
                ParameterException::class,
                'flow-admin-publish-news',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title&title=%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%97%E3%81%9F%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%AF%E3%80%81%E8%AA%AD%E3%82%80%E7%94%BB%E9%9D%A2%E3%81%AB%E3%81%AA%E3%81%84
            '書き込みメソッドにだけ宣言したリンクは、読む画面にない' => [
                uri_template('page://self/admin/delivery/delivery{?deliveryId}#link=self:goDeliveryList', ['deliveryId' => 'del-yamato']),
                LinkRelException::class,
                'flow-admin-open-shop',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title&title=%E9%80%81%E3%82%8A%E7%8A%B6%E7%95%AA%E5%8F%B7%E3%81%AF%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%95%E3%82%8C%E3%81%A6%E3%81%84%E3%82%8B
            '送り状番号はお届け先の書き込みメソッドにだけ宣言されている' => [
                uri_template('page://self/admin/order/shipping-address{?orderNo}#link=self:doUpdateTrackingNumber{?form*}', [
                    'orderNo' => 'past0000000000000000000000000001',
                    'form' => self::form(['orderNo' => 'past0000000000000000000000000001', 'trackingNumber' => 'TRK0001']),
                ]),
                LinkRelException::class,
                'flow-admin-fulfill-order',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title&title=%E3%83%91%E3%82%B9%E3%83%AF%E3%83%BC%E3%83%89%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%AF%E9%80%81%E4%BF%A1%E3%83%AA%E3%83%B3%E3%82%AF%E3%82%92%E5%AE%A3%E8%A8%80%E3%81%97%E3%81%AA%E3%81%84
            'パスワードフォームは送信リンクを宣言しない' => [
                uri_template('page://self/admin/change-password#link=self:doChangePassword{?form*}', ['form' => self::form(['currentPassword' => 'a', 'newPassword' => 'b'])]),
                LinkRelException::class,
                'flow-admin-secure-shop',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E4%B8%80%E8%A6%A7%E3%81%AF%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E7%94%BB%E9%9D%A2%E3%82%92%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%99%E3%82%8B
            'ブロック一覧はブロック画面を書き込みメソッドにだけ宣言する' => [
                'page://self/admin/block/block-list#link=self:goBlock',
                LinkRelException::class,
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E3%81%8A%E5%B1%8A%E3%81%91%E5%85%88%E3%81%AE%E7%B7%A8%E9%9B%86%E3%81%AF%E4%BC%9A%E5%93%A1%E7%94%BB%E9%9D%A2%E3%82%92%E6%9B%B8%E3%81%8D%E8%BE%BC%E3%81%BF%E3%83%A1%E3%82%BD%E3%83%83%E3%83%89%E3%81%AB%E3%81%A0%E3%81%91%E5%AE%A3%E8%A8%80%E3%81%99%E3%82%8B
            'お届け先の編集は会員画面を書き込みメソッドにだけ宣言する' => [
                uri_template('page://self/admin/customer-delivery-edit{?customerId}#link=self:goCustomer', ['customerId' => '0123456789abcdef0123456789abcdef']),
                LinkRelException::class,
                'flow-admin-manage-customer',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title&title=%E9%9D%9E%E4%BC%9A%E5%93%A1%E3%81%AE%E6%B3%A8%E6%96%87%E6%89%8B%E7%B6%9A%E3%81%8D%E3%81%AF%E6%9C%AA%E5%AE%9F%E8%A3%85%E3%81%A7%E3%80%81GET%20%2Fshopping%20%E3%81%AF%E5%AE%A2%E3%82%92%E3%83%AD%E3%82%B0%E3%82%A4%E3%83%B3%E3%81%B8%E9%80%81%E3%82%8B
            '非会員の注文手続きは未実装で、GET /shopping は客をログインへ送る' => [
                uri_template('page://self/shopping/non-member#link=self:doSubmitNonMember{?form*}', ['form' => self::form(self::nonMember())]),
                LinkException::class,
                'flow-customer-guest-purchase',
            ],
        ];
    }

    /**
     * The first request uploads a file: its URI and query, the file, the code and path the story ends on, then the
     * `flow-*` user story the row walks.
     *
     * @return array<string, array{string, array<string, string>, string, int, string, string|list<string>}>
     */
    public static function uploads(): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title&title=%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%82%92%E8%BF%BD%E5%8A%A0%E3%81%99%E3%82%8B%E3%81%A8%E3%80%81%E3%81%BE%E3%81%9F%E8%BF%BD%E5%8A%A0%E3%83%95%E3%82%A9%E3%83%BC%E3%83%A0%E3%81%8C%E9%96%8B%E3%81%8F
            'テンプレートを追加すると、また追加フォームが開く' => [
                'page://self/admin/template/template-add#link=self:goTemplateInstall',
                ['templateCode' => 'story-template', 'templateName' => 'Story Template', 'csrfToken' => FakeCsrfToken::DEFAULT_TOKEN],
                dirname(__DIR__) . '/fixtures/template-upload.zip',
                Code::OK,
                '/admin/template/template-add',
                'flow-admin-change-design',
            ],
        ];
    }

    /**
     * Stories that read back what they wrote, so they need the SQL context. Same row shape as followable().
     *
     * @return array<string, StoryRow>
     */
    public static function persisted(): array
    {
        $created = 'page://self/admin/news/news-list#link=self:doCreateNews{?created*}';
        $updated = $created . ',self:doUpdateNews{?updated*}';
        $news = [
            'created' => self::form([
                'newsTitle' => 'Story News',
                'publishDate' => '2027-03-01 00:00:00',
                'newsDescription' => 'Created by a story.',
                'newsUrl' => 'https://example.com/story-news',
                'linkMethod' => '0',
            ]),
            'updated' => self::form([
                'newsTitle' => 'Story News Updated',
                'publishDate' => '2027-03-02 00:00:00',
                'newsDescription' => 'Updated by a story.',
                'newsUrl' => 'https://example.com/story-news-updated',
                'linkMethod' => '0',
            ]),
            'deleted' => self::form([]),
        ];

        return self::persistedNews($news, $created, $updated) + self::persistedCreates();
    }

    /**
     * @param array<string, array<string, string>> $news
     *
     * @return array<string, StoryRow>
     */
    private static function persistedNews(array $news, string $created, string $updated): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した新着情報がその URL で表示される' => [uri_template($created, $news), Code::OK, '/admin/news/news', ['newsTitle' => 'Story News'], 'flow-admin-publish-news'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%81%AE%20ID%20%E3%81%A7%E6%AC%A1%E3%81%AE%E3%83%AA%E3%83%B3%E3%82%AF%E3%81%AE%20href%20%E3%83%86%E3%83%B3%E3%83%97%E3%83%AC%E3%83%BC%E3%83%88%E3%81%8C%E5%9F%8B%E3%81%BE%E3%82%8B
            '新着情報の ID で次のリンクの href テンプレートが埋まる' => [uri_template($updated, $news), Code::OK, '/admin/news/news', ['newsTitle' => 'Story News Updated'], 'flow-admin-publish-news'],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title&title=%E5%89%8A%E9%99%A4%E3%81%97%E3%81%9F%E6%96%B0%E7%9D%80%E6%83%85%E5%A0%B1%E3%81%8C%E4%B8%80%E8%A6%A7%E3%81%8B%E3%82%89%E6%B6%88%E3%81%88%E3%82%8B
            '削除した新着情報が一覧から消える' => [
                uri_template($updated . ',self:doDeleteNews{?deleted*}', $news),
                Code::OK,
                '/admin/news/news-list',
                [],
                'flow-admin-publish-news',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title&title=%E5%AE%A2%E3%81%8C%E3%83%88%E3%83%83%E3%83%97%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8B%E3%82%89%E4%BC%9A%E5%93%A1%E7%99%BB%E9%8C%B2%E3%81%99%E3%82%8B
            '客がトップページから会員登録する' => [
                uri_template('page://self/#link=self:goCustomerRegistration,self:doRegisterCustomer{?form*}', [
                    'form' => self::form([
                        'email' => 'story@example.com',
                        'email_confirm' => 'story@example.com',
                        'password' => 'Story-pass-2026',
                        'password_confirm' => 'Story-pass-2026',
                        'name01' => '物語',
                        'name02' => '太郎',
                        'kana01' => 'モノガタリ',
                        'kana02' => 'タロウ',
                        'phoneNumber' => '0312345678',
                        'postalCode' => '1000001',
                        'pref' => '13',
                        'addr01' => '千代田区',
                        'addr02' => '千代田1-1',
                    ]),
                ]),
                Code::OK,
                '/entry/complete',
                [],
                'flow-customer-register',
            ],
        ];
    }

    /**
     * Every create transition reads the created resource back at its Location.
     *
     * @return array<string, StoryRow>
     */
    private static function persistedCreates(): array
    {
        return [
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E3%83%9A%E3%83%BC%E3%82%B8%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成したページがその URL で表示される' => [
                uri_template('page://self/admin/page/page-list#link=self:doCreatePage{?form*}', ['form' => self::form(['pageName' => 'Story Page', 'pageUrl' => 'story-page', 'pageFileName' => 'story_page'])]),
                Code::OK,
                '/admin/page/page',
                ['pageName' => 'Story Page'],
                'flow-admin-publish-page',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E3%83%96%E3%83%AD%E3%83%83%E3%82%AF%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成したブロックがその URL で表示される' => [
                uri_template('page://self/admin/block/block-list#link=self:doCreateBlock{?form*}', ['form' => self::form(['blockName' => 'Story Block', 'blockFileName' => 'story_block_new'])]),
                Code::OK,
                '/admin/block/block',
                ['blockName' => 'Story Block'],
                'flow-admin-edit-site-parts',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した商品がその URL で表示される' => [
                uri_template('page://self/admin/product-new#link=self:doCreateProduct{?form*}', ['form' => self::form(['productCode' => 'story-product', 'productName' => 'Story Product', 'price02' => '2468', 'stock' => '8', 'productStatus' => '1', 'description' => 'Created by a story.'])]),
                Code::OK,
                '/admin/product',
                ['productName' => 'Story Product'],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E5%95%86%E5%93%81%E3%82%92%E3%82%B3%E3%83%94%E3%83%BC%E3%81%97%E3%80%81%E3%82%B3%E3%83%94%E3%83%BC%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した商品をコピーし、コピーがその URL で表示される' => [
                uri_template('page://self/admin/product-new#link=self:doCreateProduct{?created*},self:doCopyProduct{?copy*}', [
                    'created' => self::form(['productCode' => 'story-product', 'productName' => 'Story Product', 'price02' => '2468', 'stock' => '8', 'productStatus' => '1', 'description' => 'Created by a story.']),
                    'copy' => self::form(['productCode' => 'story-product', 'newProductCode' => 'story-product.copy']),
                ]),
                Code::OK,
                '/admin/product',
                ['productCode' => 'story-product.copy', 'productName' => '(コピー) Story Product'],
                'flow-admin-publish-product',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E3%82%AB%E3%83%86%E3%82%B4%E3%83%AA%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成したカテゴリがその URL で表示される' => [
                uri_template('page://self/admin/category/category-list#link=self:doCreateCategory{?form*}', ['form' => self::form(['categoryName' => 'Story Category', 'sortNo' => '90'])]),
                Code::OK,
                '/admin/category/category',
                ['categoryName' => 'Story Category'],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations,flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E8%A6%8F%E6%A0%BC%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した規格がその URL で表示される' => [
                uri_template('page://self/admin/class-name/class-name-list#link=self:doCreateClassName{?form*}', ['form' => self::form(['classNameLabel' => 'Story Class'])]),
                Code::OK,
                '/admin/class-name/class-name-list',
                [],
                ['flow-admin-define-variations', 'flow-admin-organize-catalog'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop,flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E6%94%AF%E6%89%95%E6%96%B9%E6%B3%95%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した支払方法がその URL で表示される' => [
                uri_template('page://self/admin/payment/payment-list#link=self:doCreatePayment{?form*}', ['form' => self::form(['paymentMethodName' => 'Story Pay', 'charge' => '220', 'ruleMin' => '0', 'ruleMax' => '999999', 'visible' => '1'])]),
                Code::OK,
                '/admin/payment/payment',
                ['payment.paymentMethodName' => 'Story Pay'],
                ['flow-admin-open-shop', 'flow-admin-change-shop-terms'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop,flow-admin-change-shop-terms&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E9%85%8D%E9%80%81%E6%96%B9%E6%B3%95%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した配送方法がその URL で表示される' => [
                uri_template('page://self/admin/delivery/delivery-list#link=self:doCreateDelivery{?form*}', ['form' => self::form(['deliveryName' => 'Story Delivery', 'visible' => '1'])]),
                Code::OK,
                '/admin/delivery/delivery',
                ['delivery.deliveryName' => 'Story Delivery'],
                ['flow-admin-open-shop', 'flow-admin-change-shop-terms'],
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E3%82%BF%E3%82%B0%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成したタグがその URL で表示される' => [
                uri_template('page://self/admin/tag/tag-list#link=self:doCreateTag{?form*}', ['form' => self::form(['tagName' => 'Story Tag'])]),
                Code::OK,
                '/admin/tag/tag-list',
                [],
                'flow-admin-organize-catalog',
            ],
            // @see https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title&title=%E4%BD%9C%E6%88%90%E3%81%97%E3%81%9F%E4%BC%9A%E5%93%A1%E3%81%8C%E3%81%9D%E3%81%AE%20URL%20%E3%81%A7%E8%A1%A8%E7%A4%BA%E3%81%95%E3%82%8C%E3%82%8B
            '作成した会員がその URL で表示される' => [
                uri_template('page://self/admin/customer-list#link=self:doCreateCustomer{?form*}', ['form' => self::form(['email' => 'story-customer@example.com', 'password' => 'Story-pass-2026', 'name01' => '管理', 'name02' => '顧客', 'kana01' => 'カンリ', 'kana02' => 'コキャク', 'phoneNumber' => '0312345678', 'postalCode' => '1000001', 'pref' => '13', 'addr01' => '千代田区', 'addr02' => '管理1-1'])]),
                Code::OK,
                '/admin/customer',
                ['email' => 'story-customer@example.com'],
                'flow-admin-manage-customer',
            ],
        ];
    }

    /** @return array<string, string> */
    private static function nonMember(): array
    {
        return [
            'name01' => '山田',
            'name02' => '太郎',
            'kana01' => 'ヤマダ',
            'kana02' => 'タロウ',
            'email' => 'taro@example.com',
            'phoneNumber' => '0312345678',
            'postalCode' => '1500001',
            'pref' => '13',
            'addr01' => '渋谷',
            'addr02' => '1-1',
        ];
    }

    /** @return array<string, string> */
    private static function inquiry(): array
    {
        return [
            'contactName01' => '山田',
            'contactName02' => '太郎',
            'contactEmail' => 'yamada@example.com',
            'contactContents' => 'A story asks a question.',
        ];
    }

    /**
     * The fields a form sends, with the CSRF token the page carries
     *
     * @param array<string, string> $fields
     *
     * @return array<string, string>
     */
    private static function form(array $fields): array
    {
        return $fields + ['csrfToken' => FakeCsrfToken::DEFAULT_TOKEN];
    }
}
