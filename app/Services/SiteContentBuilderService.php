<?php

namespace App\Services;

use App\Models\ContentSection;
use Illuminate\Support\Str;

class SiteContentBuilderService
{
    public function __construct(private SiteContentElementCatalog $catalog) {}

    /** @return array<string, string> */
    public function pageMetadata(string $pageKey): array
    {
        $pageName = ContentSection::pageOptions()[$pageKey] ?? Str::headline($pageKey);
        $group = collect(ContentSection::pageGroups())
            ->first(fn (array $pageGroup): bool => in_array($pageKey, $pageGroup['page_keys'], true));

        return [
            'title' => $pageName,
            'slug' => Str::slug($pageName),
            'page_type' => match ($group['title'] ?? '') {
                'Authentication Screens' => 'auth',
                'Customer and Order Screens' => 'account',
                'Storefront Screens' => 'storefront',
                default => 'content',
            },
        ];
    }

    /** @return list<array<string, mixed>> */
    public function starterSections(string $pageKey): array
    {
        $screen = match ($pageKey) {
            'auth_login' => [
                'title' => 'Login screen',
                'heading' => 'Log in',
                'tagline' => 'Enter your credentials to access your clean routine',
                'body' => null,
            ],
            'auth_register' => [
                'title' => 'Create account screen',
                'heading' => 'Create Account',
                'tagline' => 'Enter your credentials to access your clean routine',
                'body' => null,
            ],
            'auth_reset_password' => [
                'title' => 'Forgot password screen',
                'heading' => 'Forgot password?',
                'tagline' => 'Please enter your email here, We will send you an OTP to reset your password!',
                'body' => null,
            ],
            'auth_otp' => [
                'title' => 'Email verification screen',
                'heading' => 'Enter OTP',
                'tagline' => 'Please enter the OTP we sent to your email to reset your password!',
                'body' => null,
            ],
            'auth_new_password' => [
                'title' => 'New password screen',
                'heading' => 'Set New Password',
                'tagline' => 'Please enter your new password here!',
                'body' => null,
            ],
            'password_update' => [
                'title' => 'Update password form',
                'heading' => 'Update Password',
                'tagline' => 'Change the password you use to sign in.',
                'body' => 'Enter your current password, then choose and confirm a new password.',
            ],
            'account_password' => [
                'title' => 'Account password',
                'heading' => 'Password',
                'tagline' => null,
                'body' => null,
            ],
            'auth_logout' => [
                'title' => 'Logout screen',
                'heading' => 'Log out',
                'tagline' => 'You can sign in again whenever you’re ready.',
                'body' => 'You will be securely signed out of your account.',
            ],
            'auth_logout_confirm' => [
                'title' => 'Logout confirmation',
                'heading' => 'Ready to leave?',
                'tagline' => 'Your saved pieces will be here when you return.',
                'body' => 'Would you like to sign out of your account now?',
            ],
            'account_dashboard' => [
                'title' => 'Account dashboard',
                'heading' => 'Your little corner.',
                'tagline' => 'Your account, saved details and recent orders in one place.',
                'body' => 'Choose a section below to manage your profile, addresses, wishlist or orders.',
            ],
            'account_profile' => [
                'title' => 'Customer profile',
                'heading' => 'Personal Profile',
                'tagline' => 'Your details, just as you saved them.',
                'body' => 'Review the personal information associated with your account.',
            ],
            'profile_edit' => [
                'title' => 'Edit profile form',
                'heading' => 'Personal Profile',
                'tagline' => 'Keep your account details up to date.',
                'body' => 'Edit your personal information and save your changes.',
            ],
            'address' => [
                'title' => 'Address book',
                'heading' => 'Saved Addresses',
                'tagline' => 'Choose where your accessories should be delivered.',
                'body' => 'Add, edit or remove the delivery addresses saved to your account.',
            ],
            'address_add' => [
                'title' => 'Add address form',
                'heading' => 'New Address',
                'tagline' => 'Where should we send your order?',
                'body' => 'Enter the recipient and delivery address details below.',
            ],
            'address_empty' => [
                'title' => 'Empty address book',
                'heading' => 'No saved addresses',
                'tagline' => 'Save your shipping address for a faster checkout next time.',
                'body' => 'Add your first delivery address to see it here.',
            ],
            'cart' => [
                'title' => 'Shopping bag',
                'heading' => 'Your Shopping Bag',
                'tagline' => 'A lovely selection is taking shape.',
                'body' => 'Review your selected accessories and quantities before checkout.',
            ],
            'cart_empty' => [
                'title' => 'Empty shopping bag',
                'heading' => 'Your Cart is Empty',
                'tagline' => 'Add some items to your cart to continue shopping.',
                'body' => 'Explore the collection and add something you love to your bag.',
            ],
            'checkout' => [
                'title' => 'Checkout with saved address',
                'heading' => 'Secure Checkout',
                'tagline' => 'Review your delivery details before placing your order.',
                'body' => 'Confirm your contact details, delivery address and order summary.',
            ],
            'checkout_address_form' => [
                'title' => 'Checkout with new address',
                'heading' => 'Delivery Address',
                'tagline' => 'Add the address for this delivery.',
                'body' => 'Enter your delivery details, then return to checkout to review your order.',
            ],
            'wishlist' => [
                'title' => 'Saved wishlist',
                'heading' => 'Your Wishlist',
                'tagline' => 'The pieces you have saved for later.',
                'body' => 'Your saved accessories are shown below.',
            ],
            'wishlist_empty' => [
                'title' => 'Empty wishlist',
                'heading' => 'Your Wishlist is Empty',
                'tagline' => 'Add some stunning pieces to your wishlist to see them here.',
                'body' => 'Save an accessory from the collection and it will appear here.',
            ],
            'search_empty' => [
                'title' => 'Empty search results',
                'heading' => 'Oops! No items found',
                'tagline' => 'Can’t find what you are looking for. Explore our featured collections instead.',
                'body' => 'Try searching for earrings, necklaces, rings or bags.',
            ],
            'not_found' => [
                'title' => 'Page not found',
                'heading' => 'Oops! This page slipped away',
                'tagline' => 'Looks like this little accessory is missing. Let’s help you find something beautiful instead.',
                'body' => 'The page you are looking for might have been moved or removed.',
            ],
            'orders' => [
                'title' => 'Order history',
                'heading' => 'Orders',
                'tagline' => 'Your purchases and their latest updates.',
                'body' => 'Select an order to review its items, delivery details and status.',
            ],
            'orders_empty' => [
                'title' => 'Empty order history',
                'heading' => 'No orders yet',
                'tagline' => 'Once you place an order, you will see its tracking and updates here.',
                'body' => 'Orders you place will appear here with their latest updates.',
            ],
            'order_confirmation' => [
                'title' => 'Order confirmation',
                'heading' => 'Your order has been confirmed!',
                'tagline' => 'Thank you for choosing a piece from our collection.',
                'body' => 'Your order details and delivery information are below.',
            ],
            'order_detail' => [
                'title' => 'Delivered order details',
                'heading' => 'Order Details',
                'tagline' => 'Delivered',
                'body' => 'Review the items, delivery details and invoice for this order.',
            ],
            'order_placed' => [
                'title' => 'Placed order details',
                'heading' => 'Order Details',
                'tagline' => 'Order Placed',
                'body' => 'We’ve received this order. View its details and latest updates below.',
            ],
            'order_shipped' => [
                'title' => 'Shipped order details',
                'heading' => 'Order Details',
                'tagline' => 'Shipped',
                'body' => 'Your order is on its way. Check the tracking details below.',
            ],
            'cancel_order' => [
                'title' => 'Cancellation request',
                'heading' => 'Request Order Cancellation',
                'tagline' => 'Tell us why you would like to cancel.',
                'body' => 'We’ll review your request and share an update with you.',
            ],
            'return_order' => [
                'title' => 'Return request',
                'heading' => 'Request a Return',
                'tagline' => 'Tell us about the item you would like to return.',
                'body' => 'Return requests are reviewed according to the store’s return policy.',
            ],
            'invoice' => [
                'title' => 'Order invoice',
                'heading' => 'Tax Invoice',
                'tagline' => 'Invoice details for this order.',
                'body' => 'Order, merchant, tax and payment values are supplied from the saved transaction.',
            ],
            'home' => [
                'title' => 'Home page introduction',
                'heading' => null,
                'tagline' => null,
                'body' => null,
            ],
            'about' => [
                'title' => 'Our story',
                'heading' => null,
                'tagline' => null,
                'body' => null,
            ],
            'contact' => [
                'title' => 'Contact introduction',
                'heading' => null,
                'tagline' => null,
                'body' => null,
            ],
            'faq' => [
                'title' => 'FAQ introduction',
                'heading' => null,
                'tagline' => null,
                'body' => null,
            ],
            'journal' => [
                'title' => 'Journal introduction',
                'heading' => null,
                'tagline' => null,
                'body' => null,
            ],
            'journal_article' => [
                'title' => 'Journal article introduction',
                'heading' => 'Style notes',
                'tagline' => 'A closer look at the details.',
                'body' => 'Read the latest from our journal.',
            ],
            'policies' => [
                'title' => 'Store policies introduction',
                'heading' => 'Store policies',
                'tagline' => 'Information about shopping with us.',
                'body' => 'Choose a policy to find details about orders, delivery, returns and privacy.',
            ],
            default => [
                'title' => ContentSection::pageOptions()[$pageKey] ?? Str::headline($pageKey),
                'heading' => ContentSection::pageOptions()[$pageKey] ?? Str::headline($pageKey),
                'tagline' => null,
                'body' => 'Add approved introductory content for this page.',
            ],
        };

        $formFields = $this->pageFormFields($pageKey);
        $section = $this->section(
            $pageKey,
            'screen_content',
            $screen['title'],
            $formFields === [] ? $this->legacyPageElements($pageKey) : [],
        );
        $section['heading'] = $screen['heading'];
        $section['tagline'] = $screen['tagline'];
        $section['body'] = $screen['body'];
        $section['form_fields'] = $formFields;

        return [$section];
    }

    /** @return list<array{key: string, label: string, type: string, placeholder?: string, required?: bool, options?: array<string, string>}> */
    private function pageFormFields(string $pageKey): array
    {
        return match ($pageKey) {
            'auth_login', 'auth_register', 'auth_reset_password', 'auth_otp', 'auth_new_password', 'auth_logout', 'auth_logout_confirm' => [],
            'account_dashboard' => [
                ['key' => 'profile', 'label' => 'Personal Profile', 'type' => 'link'],
                ['key' => 'addresses', 'label' => 'Address Book', 'type' => 'link'],
                ['key' => 'wishlist', 'label' => 'Wishlist', 'type' => 'link'],
                ['key' => 'orders', 'label' => 'Orders', 'type' => 'link'],
                ['key' => 'password', 'label' => 'Password', 'type' => 'link'],
            ],
            'account_profile' => [
                ['key' => 'name', 'label' => 'Full Name', 'type' => 'display'],
                ['key' => 'email', 'label' => 'Email Address', 'type' => 'display'],
                ['key' => 'phone', 'label' => 'Mobile Number', 'type' => 'display'],
                ['key' => 'date_of_birth', 'label' => 'Date of Birth', 'type' => 'display'],
                ['key' => 'edit_profile', 'label' => 'Edit Profile', 'type' => 'button'],
            ],
            'profile_edit' => [
                ['key' => 'name', 'label' => 'Full Name', 'type' => 'text'],
                ['key' => 'email', 'label' => 'Email Address', 'type' => 'email'],
                ['key' => 'phone', 'label' => 'Mobile Number', 'type' => 'tel'],
                ['key' => 'date_of_birth', 'label' => 'Date of Birth', 'type' => 'date'],
                ['key' => 'save_changes', 'label' => 'Save Changes', 'type' => 'button'],
            ],
            'address' => [
                ['key' => 'add_address', 'label' => 'Add New Address', 'type' => 'button'],
                ['key' => 'edit_address', 'label' => 'Edit Address', 'type' => 'button'],
                ['key' => 'delete_address', 'label' => 'Remove Address', 'type' => 'button'],
            ],
            'address_add', 'checkout_address_form' => [
                ['key' => 'full_name', 'label' => 'Full Name', 'placeholder' => 'Enter your full name', 'type' => 'text', 'required' => true],
                ['key' => 'email', 'label' => 'Email Address', 'placeholder' => 'Enter your email address', 'type' => 'email', 'required' => true],
                ['key' => 'phone', 'label' => 'Phone Number', 'placeholder' => 'Enter your phone number', 'type' => 'tel', 'required' => true],
                ['key' => 'address_type', 'label' => 'Address Type', 'type' => 'select', 'options' => ['home' => 'Home', 'work' => 'Work']],
                ['key' => 'address_line', 'label' => 'Address', 'placeholder' => 'House number and street', 'type' => 'text', 'required' => true],
                ['key' => 'area', 'label' => 'Area', 'type' => 'text'],
                ['key' => 'city', 'label' => 'City', 'type' => 'text', 'required' => true],
                ['key' => 'state', 'label' => 'State', 'type' => 'text', 'required' => true],
                ['key' => 'postal_code', 'label' => 'Postal Code', 'type' => 'text', 'required' => true],
                ['key' => 'country', 'label' => 'Country', 'type' => 'text', 'required' => true],
                ['key' => 'save_address', 'label' => 'Save Address', 'type' => 'button'],
            ],
            'cart' => [
                ['key' => 'continue_shopping', 'label' => 'Continue Shopping', 'type' => 'link'],
                ['key' => 'proceed_checkout', 'label' => 'Proceed to Checkout', 'type' => 'button'],
            ],
            'checkout' => [
                ['key' => 'add_address', 'label' => 'Add Address', 'type' => 'button'],
                ['key' => 'payment_method', 'label' => 'Payment Method', 'type' => 'label'],
                ['key' => 'order_summary', 'label' => 'Order Summary', 'type' => 'label'],
                ['key' => 'proceed_checkout', 'label' => 'Proceed to Checkout', 'type' => 'button'],
            ],
            'wishlist' => [
                ['key' => 'continue_shopping', 'label' => 'Continue Shopping', 'type' => 'link'],
            ],
            'orders' => [
                ['key' => 'view_order', 'label' => 'View Order Details', 'type' => 'link'],
            ],
            'order_confirmation' => [
                ['key' => 'order_number', 'label' => 'Order Number', 'type' => 'display'],
                ['key' => 'order_date', 'label' => 'Order Date', 'type' => 'display'],
                ['key' => 'order_total', 'label' => 'Order Total', 'type' => 'display'],
                ['key' => 'view_order', 'label' => 'View Order Details', 'type' => 'link'],
                ['key' => 'continue_shopping', 'label' => 'Continue Shopping', 'type' => 'button'],
            ],
            'order_detail', 'order_placed', 'order_shipped' => [
                ['key' => 'order_number', 'label' => 'Order Number', 'type' => 'display'],
                ['key' => 'order_status', 'label' => 'Order Status', 'type' => 'display'],
                ['key' => 'tracking', 'label' => 'Tracking Details', 'type' => 'display'],
                ['key' => 'invoice', 'label' => 'View Invoice', 'type' => 'link'],
            ],
            'cancel_order' => [
                ['key' => 'reason', 'label' => 'Reason for Cancellation', 'type' => 'select', 'required' => true, 'options' => ['changed_mind' => 'Changed my mind', 'ordered_by_mistake' => 'Ordered by mistake', 'other' => 'Other']],
                ['key' => 'comments', 'label' => 'Additional Comments (Optional)', 'type' => 'textarea'],
                ['key' => 'submit_request', 'label' => 'Submit Cancellation Request', 'type' => 'button'],
            ],
            'return_order' => [
                ['key' => 'reason', 'label' => 'Reason for Return', 'type' => 'select', 'required' => true, 'options' => ['damaged' => 'Item arrived damaged', 'incorrect_item' => 'Incorrect item received', 'not_as_expected' => 'Item is not as expected', 'other' => 'Other']],
                ['key' => 'comments', 'label' => 'Additional Comments (Optional)', 'type' => 'textarea'],
                ['key' => 'photos', 'label' => 'Product Photos (Optional)', 'type' => 'file'],
                ['key' => 'submit_request', 'label' => 'Submit Return Request', 'type' => 'button'],
            ],
            'invoice' => [
                ['key' => 'invoice_number', 'label' => 'Invoice Number', 'type' => 'display'],
                ['key' => 'invoice_date', 'label' => 'Invoice Date', 'type' => 'display'],
                ['key' => 'billing_address', 'label' => 'Billing Address', 'type' => 'display'],
                ['key' => 'shipping_address', 'label' => 'Shipping Address', 'type' => 'display'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'display'],
                ['key' => 'tax', 'label' => 'Tax', 'type' => 'display'],
                ['key' => 'shipping', 'label' => 'Shipping', 'type' => 'display'],
                ['key' => 'total', 'label' => 'Total', 'type' => 'display'],
            ],
            default => [],
        };
    }

    /** @return list<array<string, mixed>> */
    private function legacyPageElements(string $pageKey): array
    {
        return match ($pageKey) {
            'home' => [
                $this->element($pageKey, 'image', 'campaign_image', 'Campaign image'),
                $this->element($pageKey, 'button', 'primary_action', 'Explore Now'),
                $this->element($pageKey, 'collection_display', 'featured_collections', 'Featured collections', ['binding' => 'catalog.collections']),
                $this->element($pageKey, 'featured_products', 'featured_products', 'Featured products', ['binding' => 'catalog.products']),
            ],
            'about' => [$this->element($pageKey, 'image_with_text', 'brand_story', 'Brand story')],
            'contact' => [
                $this->element($pageKey, 'contact_information', 'contact_details', 'Contact information'),
                $this->element($pageKey, 'textarea', 'contact_message', 'Message', ['binding' => 'content.contact.submit']),
            ],
            'faq' => [$this->element($pageKey, 'faq_accordion', 'frequently_asked_questions', 'Frequently asked questions', ['binding' => 'content.faqs'])],
            'journal' => [$this->element($pageKey, 'product_carousel', 'journal_articles', 'Journal articles', ['binding' => 'content.journals'])],
            'journal_article' => [$this->element($pageKey, 'rich_text', 'article_body', 'Article content')],
            'policies' => [$this->element($pageKey, 'rich_text', 'policy_content', 'Policy content')],
            default => [],
        };
    }

    /** @param array<string, mixed> $properties
     * @return array<string, mixed>
     */
    private function element(string $pageKey, string $type, string $name, string $label, array $properties = []): array
    {
        $element = $this->catalog->makeElement($type, $pageKey);
        $element['name'] = $name;
        $element['label'] = $label;
        $element['properties'] = $properties;

        return $element;
    }

    /** @return array<string, mixed> */
    private function section(string $pageKey, string $key, string $title, array $elements): array
    {
        [$imagePath, $imageAltText] = $key === 'screen_content' ? match ($pageKey) {
            'auth_login' => ['site-content/auth-login.jpg', 'Model wearing layered gold necklaces'],
            'auth_register' => ['site-content/auth-register.jpg', 'Model wearing gold statement earrings'],
            'auth_reset_password' => ['site-content/auth-forgot-password.jpg', 'Gold rings and bracelets'],
            'auth_otp' => ['site-content/auth-otp.jpg', 'Gold sunglasses'],
            'auth_new_password' => ['site-content/auth-new-password.jpg', 'Gold wristwatch'],
            'cart_empty' => ['site-content/empty-cart.svg', 'Illustration of an empty shopping bag'],
            'wishlist_empty' => ['site-content/empty-wishlist.svg', 'Illustration of a wish heart with a gold star'],
            'search_empty' => ['site-content/empty-search.svg', 'Illustration of no items found'],
            'not_found' => ['site-content/empty-404.svg', 'Illustration for 404 page'],
            'address_empty' => ['site-content/empty-address-book.svg', 'Illustration of an empty address book'],
            'orders_empty' => ['site-content/empty-orders.svg', 'Illustration of a neatly wrapped parcel'],
            default => [null, null],
        } : [null, null];

        $buttonLabel = match ($pageKey) {
            'cart_empty', 'wishlist_empty', 'search_empty' => 'Continue shopping',
            'not_found' => 'Back to Home',
            'orders_empty' => 'Start shopping',
            'address_empty' => 'Add address',
            'auth_login' => 'Login',
            'auth_register' => 'Register',
            'auth_reset_password' => 'Send OTP',
            'auth_otp' => 'Continue',
            'auth_new_password' => 'Confirm',
            'auth_logout_confirm' => 'Log out',
            default => null,
        };

        $buttonUrl = match ($pageKey) {
            'cart_empty', 'wishlist_empty', 'search_empty', 'orders_empty' => '/shop',
            'not_found' => '/',
            'address_empty' => '/account/addresses/new',
            'auth_login', 'auth_register' => '/account',
            'auth_reset_password' => '/auth/otp',
            'auth_otp' => '/auth/new-password',
            'auth_new_password', 'auth_logout_confirm' => '/auth/login',
            default => null,
        };

        return [
            'id' => (string) Str::uuid(),
            'record_id' => null,
            'page_key' => $pageKey,
            'section_key' => $key,
            'title' => $title,
            'heading' => null,
            'tagline' => null,
            'subline' => null,
            'body' => null,
            'button_label' => $buttonLabel,
            'button_url' => $buttonUrl,
            'image_path' => $imagePath,
            'image_alt_text' => $imageAltText,
            'video_path' => null,
            'video_url' => null,
            'tags' => [],
            'settings' => $pageKey === 'auth_login' && $key === 'screen_content' ? [
                'success_message' => 'Signed out successfully',
                'success_message_variant' => 'success',
            ] : [],
            'form_fields' => [],
            'elements' => $elements,
            'is_active' => true,
        ];
    }
}
