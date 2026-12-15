<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class ContentSection extends Model
{
    protected $fillable = ['page_key', 'section_key', 'title', 'heading', 'tagline', 'subline', 'body', 'button_label', 'button_url', 'image_path', 'image_alt_text', 'video_path', 'video_url', 'tags', 'settings', 'form_fields', 'elements', 'sort_order', 'is_active', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'settings' => 'array',
            'form_fields' => 'array',
            'elements' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'page_key', 'page_key');
    }

    protected static function booted(): void
    {
        $forgetCache = function (ContentSection $section): void {
            Cache::forget('cms:page:sections:'.$section->page_key);
            Cache::forget('cms:page:sections:v2:'.$section->page_key);
            Cache::forget('site_sections_'.$section->page_key);
            Cache::forget('site_sections_v2_'.$section->page_key);
            Cache::forget('site_home_payload');
            Cache::forget('site_home_payload_v2');
            Cache::forget('site_about_payload');
            Cache::forget('site_footer_payload');
            Cache::forget('site_navigation_footer_payload');
            Cache::forget('site_header_payload');
            Cache::forget('site_navigation_header_payload');
            Cache::forget('site_branding_payload');
            Cache::forget('site_auth_pages_payload');
            Cache::forget('site_faq_page_payload');
        };

        static::saved($forgetCache);
        static::deleted($forgetCache);
    }

    /** @return array<string, string> */
    public static function pageOptions(): array
    {
        return array_replace([
            'home' => 'Home Page',
            'branding' => 'Brand Identity',
            'header' => 'Menu & Header Settings',
            'footer' => 'Footer',
            'not_found' => 'Not Found Page',
            'search' => 'Search Page',
            'journal' => 'Journal Page',
            'journal_detail' => 'Journal Detail',
            'product_detail' => 'Product Detail',
            'order_return' => 'Order Return',
            'order_cancel' => 'Order Cancel',
            'customer_account' => 'Customer Account Dashboard',
            'tax_invoice' => 'Tax Invoice',
            'cart_checkout' => 'Cart & Checkout',
            'about' => 'About Us',
            'contact' => 'Contact Us',
            'faq' => 'FAQ Page',
            'auth_login' => 'Login',
            'auth_logout' => 'Logout',
            'auth_logout_confirm' => 'Logout Confirmation',
            'auth_register' => 'Register',
            'auth_email_verification' => 'Email Verification',
            'auth_new_password' => 'New Password',
            'auth_reset_password' => 'Forgot Password',
            'auth_otp' => 'OTP',
            'cart' => 'Cart',
            'address' => 'Address',
            'wishlist' => 'Wishlist',
            'orders' => 'Orders',
            'cancel_order' => 'Cancel Order',
            'return_order' => 'Return Order',
            'checkout' => 'Checkout',
            'order_confirmation' => 'Order Confirmation',
            'order_detail' => 'Order Details',
            'account_dashboard' => 'Account Dashboard',
            'account_profile' => 'Account Profile',
            'account_password' => 'Account Password',
            'address_empty' => 'Empty Address Book',
        ], static::screenPageOptions());
    }

    /** @return array<string, string> */
    public static function screenPageOptions(): array
    {
        return [
            'auth_login' => 'Login',
            'auth_register' => 'Create Account',
            'auth_reset_password' => 'Forgot Password',
            'home' => 'Home',
            'about' => 'About',
            'contact' => 'Contact',
            'faq' => 'FAQ',
            'journal' => 'Journal Page',
            'journal_detail' => 'Journal Detail',
            'product_detail' => 'Product Detail',
            'order_return' => 'Order Return',
            'order_cancel' => 'Order Cancel',
            'customer_account' => 'Customer Account Dashboard',
            'tax_invoice' => 'Tax Invoice',
            'cart_checkout' => 'Cart & Checkout',
            'journal_detail' => 'Journal Detail',
            'product_detail' => 'Product Detail',
            'order_return' => 'Order Return',
            'order_cancel' => 'Order Cancel',
            'customer_account' => 'Customer Account Dashboard',
            'tax_invoice' => 'Tax Invoice',
            'cart_checkout' => 'Cart & Checkout',
            'journal_article' => 'Journal Article',
            'policies' => 'Policies',
            'not_found' => '404 Not Found',
            'auth_otp' => 'OTP Verification',
            'auth_new_password' => 'Set New Password',
            'search' => 'Search Results',
            'filtered_category' => 'Filtered Category Results',
            'search_empty' => 'Search Empty State',
            'shop_all' => 'Shop All',
            'wishlist_empty' => 'Wishlist Empty State',
            'category_listing' => 'Category Listing',
            'product_detail' => 'Product Detail',
            'order_return' => 'Order Return',
            'order_cancel' => 'Order Cancel',
            'customer_account' => 'Customer Account Dashboard',
            'tax_invoice' => 'Tax Invoice',
            'cart_checkout' => 'Cart & Checkout',
            'cart_empty' => 'Cart Empty State',
            'cart' => 'Cart with Items',
            'checkout' => 'Checkout with Saved Address',
            'checkout_address_form' => 'Checkout with New Address',
            'order_confirmation' => 'Order Confirmation',
            'account_dashboard' => 'Account Dashboard',
            'account_profile' => 'Account Profile',
            'address' => 'Saved Addresses',
            'orders' => 'Orders List',
            'order_detail' => 'Order Detail — Delivered',
            'order_placed' => 'Order Detail — Placed',
            'order_shipped' => 'Order Detail — Shipped',
            'account_password' => 'Account Password',
            'auth_logout' => 'Logout',
            'profile_edit' => 'Edit Profile',
            'address_add' => 'Add Address',
            'orders_empty' => 'Orders Empty State',
            'return_order' => 'Return Request',
            'cancel_order' => 'Cancellation Request',
            'invoice' => 'Tax Invoice',
            'password_update' => 'Update Password',
            'auth_logout_confirm' => 'Logout Confirmation',
            'address_empty' => 'Address Book Empty State',
        ];
    }

    /** @return array<string, array{title: string, page_keys: list<string>}> */
    public static function pageGroups(): array
    {
        return [
            'branding' => ['title' => 'Brand Identity', 'page_keys' => ['branding']],
            'footer' => ['title' => 'Footer', 'page_keys' => ['footer']],
            'auth' => [
                'title' => 'Authentication Screens',
                'page_keys' => [
                    'auth_login', 'auth_register', 'auth_reset_password', 'auth_otp',
                    'auth_new_password', 'account_password', 'password_update', 'auth_logout',
                    'auth_logout_confirm',
                ],
            ],
            'storefront' => [
                'title' => 'Storefront Screens',
                'page_keys' => [
                    'home', 'about', 'contact', 'faq', 'journal', 'journal_article', 'policies', 'not_found',
                    'search', 'filtered_category', 'search_empty', 'shop_all', 'category_listing', 'product_detail',
                ],
            ],
            'account' => [
                'title' => 'Customer and Order Screens',
                'page_keys' => [
                    'wishlist', 'wishlist_empty', 'cart_empty', 'cart', 'checkout', 'checkout_address_form',
                    'order_confirmation', 'account_dashboard', 'account_profile', 'profile_edit', 'address',
                    'address_add', 'address_empty', 'orders', 'orders_empty', 'order_detail', 'order_placed',
                    'order_shipped', 'return_order', 'cancel_order', 'invoice',
                ],
            ],
        ];
    }

    /** @return array<string, string> */
    public static function pageDescriptions(): array
    {
        return [
            'auth_login' => 'Login form heading, instructions, image, field labels and actions.',
            'auth_register' => 'Create-account fields, terms copy, image and actions.',
            'auth_reset_password' => 'Forgot-password instructions, email field and recovery actions.',
            'home' => 'Campaigns, collections, product highlights and brand-story sections.',
            'about' => 'Brand story, values, craftsmanship and supporting imagery.',
            'contact' => 'Contact form fields/topic options, support details and help links.',
            'faq' => 'FAQ introduction, category labels and customer guidance.',
            'journal' => 'Journal listing introduction, featured story and editorial imagery.',
            'journal_article' => 'Article-specific heading, introduction, ordered content sections and imagery.',
            'policies' => 'Policy index introduction and links; legal text is managed as separate CMS pages.',
            'not_found' => '404 heading, message, image and recovery action.',
            'auth_otp' => 'OTP verification instructions, code field and continue action.',
            'auth_new_password' => 'Reset-password screen heading, guidance, fields and action.',
            'search' => 'Search results heading, input labels and promotional content.',
            'filtered_category' => 'Filtered listing labels, category copy, sort/filter actions and empty results copy.',
            'search_empty' => 'Search no-results heading, message, illustration and recovery link.',
            'shop_all' => 'Shop-all heading, introduction and promotional content.',
            'wishlist_empty' => 'Wishlist empty-state copy, illustration and continue-shopping action.',
            'category_listing' => 'Category introduction, filter/sort labels and supporting content.',
            'product_detail' => 'Product screen labels and actions; product facts and gallery come from product data.',
            'cart_empty' => 'Empty-cart message, illustration and shopping action.',
            'cart' => 'Cart screen labels and actions; cart lines and totals come from customer cart data.',
            'checkout' => 'Saved-address checkout labels and guidance; addresses, payment state and totals are dynamic.',
            'checkout_address_form' => 'Checkout address form labels, guidance and save action.',
            'order_confirmation' => 'Confirmation message and next-step actions; order values are dynamic.',
            'account_dashboard' => 'Account greeting and navigation labels; profile/order counts are dynamic.',
            'account_profile' => 'Profile screen headings; customer profile values are dynamic.',
            'wishlist' => 'Saved-wishlist headings and actions; saved items come from customer wishlist data.',
            'address' => 'Saved-address headings and actions; address values are customer data.',
            'orders' => 'Order list heading and actions; order details are customer data.',
            'order_detail' => 'Delivered order detail copy and labels; order values are dynamic.',
            'order_placed' => 'Placed order status copy and labels; order values are dynamic.',
            'order_shipped' => 'Shipped order status copy and labels; order values are dynamic.',
            'account_password' => 'Account password page guidance and action labels.',
            'auth_logout' => 'Logout action screen copy and links.',
            'profile_edit' => 'Profile-edit labels and actions; profile values are customer data.',
            'address_add' => 'Address form labels and save action.',
            'orders_empty' => 'Empty-order message, illustration and shop action.',
            'return_order' => 'Return eligibility, form labels, reason options and submit/cancel actions.',
            'cancel_order' => 'Cancellation guidance, reason options and confirmation actions.',
            'invoice' => 'Invoice display labels and merchant support copy; transaction values are dynamic.',
            'password_update' => 'Update-password form labels and action; password handling remains functional behavior.',
            'auth_logout_confirm' => 'Logout confirmation copy and separate confirm/cancel actions.',
            'address_empty' => 'Empty address-book message, illustration and add-address action.',
            'branding' => 'Store wordmark, brand name and accessible logo image.',
            'footer' => 'Shared footer copy and grouped links.',
            'auth_email_verification' => 'Legacy email-verification content endpoint.',
            'wishlist' => 'Legacy wishlist content endpoint.',
        ];
    }

    /** @return array{title: string, heading: string, body: string, form_fields: string} */
    public static function editorFieldLabels(string $pageKey): array
    {
        return match ($pageKey) {
            'auth_login' => ['title' => 'Login content block name', 'heading' => 'Login screen heading', 'body' => 'Login instructions and supporting copy for this section', 'form_fields' => 'Login inputs and actions'],
            'auth_register' => ['title' => 'Registration content block name', 'heading' => 'Create-account heading', 'body' => 'Registration instructions and terms copy for this section', 'form_fields' => 'Registration inputs, consent, and actions'],
            'auth_reset_password' => ['title' => 'Recovery content block name', 'heading' => 'Forgot-password heading', 'body' => 'Password recovery instructions for this section', 'form_fields' => 'Recovery email input and actions'],
            'auth_otp' => ['title' => 'OTP content block name', 'heading' => 'OTP verification heading', 'body' => 'Code delivery and verification instructions for this section', 'form_fields' => 'Verification inputs and actions'],
            'auth_new_password' => ['title' => 'Reset-password content block name', 'heading' => 'Set-new-password heading', 'body' => 'New-password instructions for this section', 'form_fields' => 'New-password inputs and actions'],
            'password_update' => ['title' => 'Password-update content block name', 'heading' => 'Update-password heading', 'body' => 'Account password guidance for this section', 'form_fields' => 'Current, new, and confirmation password fields and actions'],
            'auth_logout' => ['title' => 'Logout content block name', 'heading' => 'Logout screen heading', 'body' => 'Logout message for this section', 'form_fields' => 'Logout actions'],
            'auth_logout_confirm' => ['title' => 'Logout-confirmation content block name', 'heading' => 'Logout confirmation heading', 'body' => 'Confirmation message for this section', 'form_fields' => 'Confirm and cancel actions'],
            'contact' => ['title' => 'Contact content block name', 'heading' => 'Contact section heading', 'body' => 'Contact instructions or support details for this section', 'form_fields' => 'Contact form fields, topics, and actions'],
            'checkout' => ['title' => 'Saved-address checkout block name', 'heading' => 'Saved-address checkout heading', 'body' => 'Saved-address checkout guidance for this section', 'form_fields' => 'Saved-address checkout labels and actions'],
            'checkout_address_form' => ['title' => 'New-address checkout block name', 'heading' => 'Address-entry section heading', 'body' => 'New delivery address instructions for this section', 'form_fields' => 'Checkout address labels, placeholders, and save action'],
            'return_order' => ['title' => 'Return-request block name', 'heading' => 'Return request heading', 'body' => 'Return instructions and eligibility copy for this section', 'form_fields' => 'Return reasons and request fields'],
            'cancel_order' => ['title' => 'Cancellation block name', 'heading' => 'Cancellation request heading', 'body' => 'Cancellation instructions and refund copy for this section', 'form_fields' => 'Cancellation reasons and request fields'],
            'account_profile' => ['title' => 'Profile content block name', 'heading' => 'Profile screen heading', 'body' => 'Profile screen guidance for this section', 'form_fields' => 'Profile field labels and actions'],
            'profile_edit' => ['title' => 'Profile-edit block name', 'heading' => 'Edit-profile heading', 'body' => 'Profile-edit guidance for this section', 'form_fields' => 'Profile form labels, placeholders, and save action'],
            'address' => ['title' => 'Saved-address block name', 'heading' => 'Saved-address heading', 'body' => 'Saved-address guidance for this section', 'form_fields' => 'Saved-address actions and labels'],
            'address_add' => ['title' => 'Add-address block name', 'heading' => 'Add-address heading', 'body' => 'Address-entry guidance for this section', 'form_fields' => 'Address fields, placeholders, and save action'],
            'address_empty' => ['title' => 'Empty-address-book block name', 'heading' => 'Empty-address-book heading', 'body' => 'Empty-address-book message for this section', 'form_fields' => 'Add-address action and link'],
            'cart' => ['title' => 'Cart content block name', 'heading' => 'Cart heading', 'body' => 'Cart guidance for this section', 'form_fields' => 'Cart actions and links'],
            'cart_empty' => ['title' => 'Empty-cart block name', 'heading' => 'Empty-cart heading', 'body' => 'Empty-cart message and shopping guidance for this section', 'form_fields' => 'Empty-cart actions and links'],
            'wishlist_empty' => ['title' => 'Empty-wishlist block name', 'heading' => 'Empty-wishlist heading', 'body' => 'Empty-wishlist message for this section', 'form_fields' => 'Empty-wishlist actions and links'],
            'orders' => ['title' => 'Order-list block name', 'heading' => 'Order history heading', 'body' => 'Order history guidance for this section', 'form_fields' => 'Order actions and links'],
            'orders_empty' => ['title' => 'Empty-orders block name', 'heading' => 'Empty-orders heading', 'body' => 'Empty-orders message for this section', 'form_fields' => 'Empty-orders actions and links'],
            'order_confirmation' => ['title' => 'Confirmation content block name', 'heading' => 'Order-confirmation heading', 'body' => 'Confirmation message and next steps for this section', 'form_fields' => 'Confirmation actions and links'],
            'order_detail' => ['title' => 'Delivered-order block name', 'heading' => 'Delivered-order detail heading', 'body' => 'Delivered-order status guidance for this section', 'form_fields' => 'Delivered-order actions and links'],
            'order_placed' => ['title' => 'Placed-order block name', 'heading' => 'Placed-order heading', 'body' => 'Placed-order status guidance for this section', 'form_fields' => 'Placed-order actions and links'],
            'order_shipped' => ['title' => 'Shipped-order block name', 'heading' => 'Shipped-order heading', 'body' => 'Shipped-order status guidance for this section', 'form_fields' => 'Shipped-order actions and links'],
            'account_dashboard' => ['title' => 'Dashboard content block name', 'heading' => 'Account greeting or card heading', 'body' => 'Account overview copy for this section', 'form_fields' => 'Account navigation labels and actions'],
            'account_password' => ['title' => 'Account-password block name', 'heading' => 'Account-password heading', 'body' => 'Account-password guidance for this section', 'form_fields' => 'Account-password labels and actions'],
            'search' => ['title' => 'Search-results block name', 'heading' => 'Search-results heading', 'body' => 'Search-results supporting copy for this section', 'form_fields' => 'Search input and actions'],
            'search_empty' => ['title' => 'Search-empty block name', 'heading' => 'No-results heading', 'body' => 'No-results message and recovery guidance for this section', 'form_fields' => 'Search-empty actions and links'],
            'filtered_category' => ['title' => 'Filtered-results block name', 'heading' => 'Filtered-category heading', 'body' => 'Filtered-results and empty-state guidance for this section', 'form_fields' => 'Filter labels, sort options, and actions'],
            'shop_all' => ['title' => 'Shop-all block name', 'heading' => 'Shop-all heading', 'body' => 'Shop-all introduction or promotion for this section', 'form_fields' => 'Shop-all actions and links'],
            'category_listing' => ['title' => 'Category-listing block name', 'heading' => 'Category heading', 'body' => 'Category introduction and empty-state guidance for this section', 'form_fields' => 'Category/filter labels and actions'],
            'product_detail' => ['title' => 'Product-detail block name', 'heading' => 'Product-detail section heading', 'body' => 'Product-detail supporting copy for this section', 'form_fields' => 'Product action and tab labels'],
            'journal' => ['title' => 'Journal-listing block name', 'heading' => 'Journal-listing heading', 'body' => 'Editorial introduction or promotional copy for this section', 'form_fields' => 'Journal actions and links'],
            'journal_article' => ['title' => 'Article block name', 'heading' => 'Article section heading', 'body' => 'Article section copy', 'form_fields' => 'Article and related-story actions'],
            'policies' => ['title' => 'Policy-index block name', 'heading' => 'Policy-page heading', 'body' => 'Policy introduction and guidance for this section', 'form_fields' => 'Policy navigation labels and links'],
            'faq' => ['title' => 'FAQ block name', 'heading' => 'FAQ section heading', 'body' => 'FAQ introduction or supporting copy for this section', 'form_fields' => 'FAQ navigation labels and links'],
            'home' => ['title' => 'Home-page content block name', 'heading' => 'Home-page section heading', 'body' => 'Home-page section copy', 'form_fields' => 'Home-page actions and links'],
            'about' => ['title' => 'About-page content block name', 'heading' => 'About-page section heading', 'body' => 'Brand-story section copy', 'form_fields' => 'About-page actions and links'],
            'not_found' => ['title' => '404 content block name', 'heading' => '404 heading', 'body' => 'Not-found message and recovery guidance', 'form_fields' => 'Recovery actions and links'],
            'invoice' => ['title' => 'Invoice content block name', 'heading' => 'Invoice heading', 'body' => 'Invoice merchant/support copy for this section', 'form_fields' => 'Invoice display labels and links'],
            'branding' => ['title' => 'Brand asset name', 'heading' => 'Brand name shown to customers', 'body' => 'Brand description', 'form_fields' => 'Brand links'],
            'footer' => ['title' => 'Footer group name', 'heading' => 'Footer column heading', 'body' => 'Footer description or contact copy', 'form_fields' => 'Footer links and actions'],
            default => ['title' => 'Content block name', 'heading' => (static::pageOptions()[$pageKey] ?? 'Screen').' section heading', 'body' => (static::pageOptions()[$pageKey] ?? 'Screen').' copy for this section', 'form_fields' => (static::pageOptions()[$pageKey] ?? 'Screen').' fields and actions'],
        };
    }
}
