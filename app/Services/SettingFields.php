<?php

namespace App\Services;

/** The credentials the settings page asks for. Add a field here and it appears there. */
class SettingFields
{
    public const DOCS = 'https://developers.facebook.com/docs/';

    public static function sections(): array
    {
        return [
            'app' => [
                'title' => 'Meta অ্যাপ',
                'intro' => 'তিনটা চ্যানেলই এই একটা অ্যাপ দিয়ে চলে। তাই এটা আগে পূরণ করুন।',
                'doc' => 'https://developers.facebook.com/apps/',
                'docLabel' => 'Meta App Dashboard',
                'fields' => [
                    'public_url' => ['label' => 'Public URL', 'secret' => false, 'rules' => ['url:https', 'max:255'], 'help' => 'এই অ্যাপের https ঠিকানা, যেমন https://chat.example.com। Localhost-এ Meta পৌঁছাতে পারে না।'],
                    'meta_app_secret' => ['label' => 'App Secret', 'secret' => true, 'help' => 'App settings > Basic > App secret। মেসেজ আসলেই Meta থেকে এসেছে কি না, এটা দিয়ে যাচাই হয়।'],
                    'graph_version' => ['label' => 'Graph API version', 'secret' => false, 'rules' => ['regex:/^v\d+\.0$/'], 'help' => 'খালি রাখলে v27.0 ব্যবহার হবে।'],
                ],
            ],
            'messenger' => [
                'title' => 'Messenger',
                'intro' => 'Facebook Page-এর চ্যাট।',
                'doc' => self::DOCS.'messenger-platform/webhooks',
                'docLabel' => 'Messenger ডকুমেন্টেশন',
                'fields' => [
                    'messenger_page_token' => ['label' => 'Page Access Token', 'secret' => true, 'help' => 'App Dashboard-এর Messenger সেটিংস থেকে আপনার Page যোগ করে token বানান। Permission লাগবে: pages_messaging, pages_manage_metadata।'],
                ],
            ],
            'instagram' => [
                'title' => 'Instagram',
                'intro' => 'Instagram Professional অ্যাকাউন্টের DM।',
                'doc' => self::DOCS.'instagram-platform/instagram-api-with-instagram-login/messaging-api',
                'docLabel' => 'Instagram ডকুমেন্টেশন',
                'fields' => [
                    'instagram_token' => ['label' => 'Instagram Access Token', 'secret' => true, 'help' => 'Long-lived token দিন। Permission: instagram_business_basic, instagram_business_manage_messages। মেয়াদ ৬০ দিন; scheduler চালু থাকলে নিজে থেকেই বাড়বে।'],
                    'instagram_app_secret' => ['label' => 'Instagram App Secret', 'secret' => true, 'help' => 'Instagram > API setup with Instagram login পেজে পাবেন। এটা উপরের App Secret থেকে আলাদা।'],
                ],
            ],
            'whatsapp' => [
                'title' => 'WhatsApp',
                'intro' => 'WhatsApp Business নম্বরের চ্যাট।',
                'doc' => 'https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/send-messages',
                'docLabel' => 'WhatsApp ডকুমেন্টেশন',
                'fields' => [
                    'whatsapp_phone_number_id' => ['label' => 'Phone Number ID', 'secret' => false, 'rules' => ['regex:/^\d+$/'], 'help' => 'WhatsApp > API Setup পেজে পাবেন। এটা ফোন নম্বর নয়, একটা আলাদা ID।'],
                    'whatsapp_business_account_id' => ['label' => 'WhatsApp Business Account ID', 'secret' => false, 'rules' => ['regex:/^\d+$/'], 'help' => 'একই পেজে, Phone Number ID-র পাশে।'],
                    'whatsapp_token' => ['label' => 'Access Token', 'secret' => true, 'help' => 'স্থায়ী ব্যবহারের জন্য System User token বানান। API Setup পেজের token অল্প সময়েই শেষ হয়ে যায়। Permission: whatsapp_business_messaging, whatsapp_business_management।'],
                ],
            ],
        ];
    }
}
