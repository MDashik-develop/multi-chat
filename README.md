# MultiChat

Messenger, Instagram ও WhatsApp-এর চ্যাট এক ইনবক্সে। Laravel 13, Blade, MySQL।

## চালানো

    composer install && npm install
    cp .env.example .env && php artisan key:generate   # শুধু প্রথমবার
    php artisan migrate
    php artisan multichat:admin you@example.com         # পাসওয়ার্ড দেখাবে
    php artisan dev                                     # http://localhost:8000

`php artisan dev` সার্ভার, queue আর Vite একসাথে চালায়।

টেস্টের জন্য `multichat_testing` নামে আলাদা একটা MySQL ডাটাবেস লাগে: `php artisan test`

## সার্ভারে

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, আর root ছাড়া আলাদা MySQL user।
- `npm run build`
- Queue worker আলাদা করে লাগে না: PHP-FPM বা LiteSpeed-এ webhook-এর পরপরই ছবি, ভয়েস ও নাম নামানো হয়।
- Cron: `* * * * * php artisan schedule:run`। এটা আটকে যাওয়া ডাউনলোড আবার চেষ্টা করে।
- `storage/app/private` ফোল্ডার ব্যাকআপ রাখুন, সার্ভার বদলালে ডাটাবেসের সাথে এটাও নিন। এর `settings.key` ফাইল দিয়ে সেটিংসের token তালা দেওয়া থাকে। ফাইলটা নিজে থেকেই তৈরি হয়, `APP_KEY` বদলালে token-এর কিছু হয় না।

## কোড কোথায়

- `app/Services/Inbox.php`: মেসেজ রাখা ও পাঠানোর মূল লজিক। Blade-এর উপর নির্ভর করে না।
- `app/Services/WebhookProcessor.php`: Meta-র পাঠানো ডেটা বোঝে।
- `app/Channels/`: প্রতিটা চ্যানেলের API।
- `app/Services/SettingFields.php`: সেটিংস পেজের field।
