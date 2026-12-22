@php($card = 'scroll-mt-4 rounded-lg border border-line bg-white p-5 sm:p-6')
@php($untested = 'mb-5 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900')
<x-layout title="গাইড">
    <main class="min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto max-w-3xl space-y-6 p-4 pb-16 sm:p-6">
            <header>
                <h1 class="text-3xl font-semibold">চ্যানেল কানেক্ট করার গাইড</h1>
                <p class="mt-2 text-soft">আগে Meta অ্যাপ বানান, তারপর একটা একটা করে চ্যানেল জুড়ুন। Messenger দিয়ে শুরু করা সবচেয়ে সহজ।</p>
                <nav aria-label="সূচি" class="mt-4 flex flex-wrap gap-2">
                    @foreach (['app' => 'Meta অ্যাপ', 'messenger' => 'Messenger', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp', 'live' => 'সবার জন্য চালু', 'server' => 'সার্ভার', 'help' => 'সমস্যা ও সমাধান'] as $id => $label)
                        <a class="btn-quiet text-sm" href="#{{ $id }}">{{ $label }}</a>
                    @endforeach
                </nav>
            </header>

            <section class="{{ $card }}">
                <h2 class="mb-2 text-xl font-semibold">শুরুর আগে যা লাগবে</h2>
                <div class="guide-text">
                    <ul>
                        <li>একটা Facebook অ্যাকাউন্ট, আর একটা Facebook Page যেটার admin আপনি</li>
                        <li>Instagram জুড়তে চাইলে Instagram Professional (Business বা Creator) অ্যাকাউন্ট</li>
                        <li>WhatsApp শেখার জন্য Meta-র দেওয়া টেস্ট নম্বরই যথেষ্ট</li>
                        <li>এই সাইটের <code>https://</code> ঠিকানা</li>
                    </ul>
                </div>
                <p class="mt-4 rounded-md bg-red-50 px-4 py-3 text-red-800">App Secret আর Access Token পাসওয়ার্ডের মতোই গোপন। কাউকে দেবেন না, স্ক্রিনশটেও ঢেকে রাখুন।</p>
            </section>

            <section id="app" class="{{ $card }}">
                <h2 class="mb-5 text-2xl font-semibold">Meta অ্যাপ</h2>
                <ol class="steps">
                    <x-step title="নতুন অ্যাপ বানান">
                        <p><a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">Meta App Dashboard</a> খুলে <b>Create App</b> চাপুন, একটা নাম দিন।</p>
                        <p>আলাদা “Test app” বানানোর দরকার নেই। দুই অ্যাপের App Secret আলাদা, তাই মিশে গেলে মেসেজ আসবে না।</p>
                    </x-step>
                    <x-step title="Use case বেছে নিন">
                        <p>শুধু এই তিনটায় টিক দিন, তারপর <b>Next</b>:</p>
                        <ul>
                            <li>Engage with customers on Messenger from Meta</li>
                            <li>Manage messaging &amp; content on Instagram</li>
                            <li>Connect with customers through WhatsApp</li>
                        </ul>
                        <p>এরপর Business portfolio বেছে নিন। WhatsApp-এর জন্য এটা লাগে।</p>
                    </x-step>
                    <x-step title="App Secret কপি করুন">
                        <p>বাঁ পাশে <b>App settings &gt; Basic</b>-এ যান। <b>App secret</b>-এর পাশে <b>Show</b> চেপে কপি করুন।</p>
                    </x-step>
                    <x-step title="এখানে সেভ করুন">
                        <p><a href="{{ route('settings') }}#app">সেটিংসের Meta অ্যাপ অংশে</a> Public URL আর App Secret দিয়ে <b>সেভ করুন</b> চাপুন।</p>
                        <p>Public URL অবশ্যই <code>https://</code> দিয়ে শুরু হবে।</p>
                    </x-step>
                    <x-step title="এই দুইটা মান হাতের কাছে রাখুন">
                        <p>প্রতিটা চ্যানেলের webhook-এ এই একই মান বসাতে হবে:</p>
                        @include('partials.webhook')
                    </x-step>
                </ol>
            </section>

            <section id="messenger" class="{{ $card }}">
                <h2 class="mb-5 text-2xl font-semibold text-messenger">Messenger</h2>
                <ol class="steps">
                    <x-step title="Messenger-এর সেটিংস খুলুন">
                        <p>Meta-তে <b>Use cases &gt; Engage with customers on Messenger from Meta &gt; Customize</b>, তারপর বাঁ পাশে <b>Messenger API Settings</b>।</p>
                    </x-step>
                    <x-step title="Webhook বসান">
                        <p><b>1. Configure webhooks</b> অংশে এই দুইটা মান দিয়ে <b>Verify and save</b> চাপুন:</p>
                        @include('partials.webhook')
                        <p>ঠিক থাকলে সবুজ টিক আসবে।</p>
                    </x-step>
                    <x-step title="Webhook field চালু করুন">
                        <p>একই অংশের তালিকায় নিচে নেমে এগুলো <b>Subscribed</b> করুন:</p>
                        <ul>
                            <li><code>messages</code>: নতুন মেসেজ। এটা না থাকলে কিছুই আসবে না</li>
                            <li><code>messaging_postbacks</code>: বোতামে চাপ</li>
                            <li><code>message_deliveries</code>: মেসেজ পৌঁছেছে কি না</li>
                            <li><code>message_reads</code>: মেসেজ দেখেছে কি না</li>
                            <li><code>message_echoes</code>: অন্য অ্যাপ থেকে দেওয়া রিপ্লাই</li>
                        </ul>
                    </x-step>
                    <x-step title="Page যোগ করে token নিন">
                        <p><b>2. Generate access tokens</b> অংশে <b>Add Page</b> চেপে আপনার Page বেছে নিন ও অনুমতি দিন। তারপর <b>Generate</b> চেপে token কপি করুন।</p>
                    </x-step>
                    <x-step title="Token সেভ করে কানেক্ট করুন">
                        <p><a href="{{ route('settings') }}#messenger">সেটিংসের Messenger অংশে</a> token বসিয়ে <b>সেভ করুন</b>, তারপর <b>কানেক্ট ও যাচাই করুন</b> চাপুন। “কানেক্টেড” দেখালে কাজ শেষ।</p>
                        <p>না হলে Meta-তে Page-এর পাশের <b>Add Subscriptions</b> চেপে উপরের একই field-গুলো টিক দিন।</p>
                    </x-step>
                    <x-step title="পরীক্ষা করুন">
                        <p>নিজের ব্যক্তিগত প্রোফাইল থেকে Page-এ একটা মেসেজ দিন। কয়েক সেকেন্ডে <a href="{{ route('inbox') }}">ইনবক্সে</a> আসবে। সেখান থেকে রিপ্লাই দিয়ে দেখুন পৌঁছায় কি না।</p>
                    </x-step>
                </ol>
            </section>

            <section id="instagram" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold text-instagram">Instagram</h2>
                <p class="{{ $untested }}">এই ধাপগুলো Meta-র ডকুমেন্টেশন দেখে লেখা, আসল অ্যাকাউন্টে এখনো পরীক্ষা করা হয়নি। বোতামের নাম একটু আলাদা হতে পারে।</p>
                <ol class="steps">
                    <x-step title="Instagram অ্যাকাউন্ট ঠিক করুন">
                        <p>Instagram অ্যাপের সেটিংস থেকে অ্যাকাউন্টটা Business বা Creator-এ বদলে নিন। Facebook Page লাগবে না, আর Meta-তে যে Facebook দিয়ে ঢুকেছেন তার সাথে আগে থেকে জোড়া না থাকলেও চলবে।</p>
                    </x-step>
                    <x-step title="Business portfolio-তে যোগ করুন">
                        <p><a href="https://business.facebook.com/settings" target="_blank" rel="noopener">Meta Business Settings</a>-এ অ্যাপের সেই একই portfolio বেছে নিন। <b>Accounts &gt; Instagram accounts &gt; Add</b> চেপে Instagram-এ লগইন করুন।</p>
                        <p>অ্যাকাউন্টটা personal হলে বা অন্য portfolio-তে থাকলে পরে তালিকায় দেখাবে না।</p>
                    </x-step>
                    <x-step title="Unified login পেজ খুলুন">
                        <p>Meta-তে <b>Use cases &gt; Manage messaging &amp; content on Instagram &gt; Customize &gt; API setup with Unified login</b>।</p>
                        <p>পুরোনো ভিডিও বা লেখায় “API setup with Instagram login” দেখাতে পারে। নতুন অ্যাপে তার জায়গায় এটাই আসে। “Facebook login”-টা নেবেন না।</p>
                    </x-step>
                    <x-step title="Configuration বানান">
                        <p>চাইলে <b>Create new configuration</b> চাপুন। <code>instagram_basic</code> আর <code>instagram_manage_messages</code> যেন থাকে, তারপর <b>Use this configuration</b>।</p>
                        <p>Redirect URL চাইলে এই সাইটের ঠিকানা দিন: <code>{{ url('/') }}</code></p>
                    </x-step>
                    <x-step title="Tester হিসেবে যোগ করে token নিন">
                        <p><b>Generate access tokens</b> অংশে <b>Add account</b> চেপে আপনার Instagram অ্যাকাউন্টকে <b>Instagram Tester</b> হিসেবে invite করুন।</p>
                        <p>ব্রাউজারে সেই Instagram অ্যাকাউন্টে ঢুকে <b>Settings &gt; Website permissions &gt; Apps and websites &gt; Tester Invites</b> থেকে Accept করুন।</p>
                        <p>Meta-র পেজ রিফ্রেশ করে <b>Generate token</b> চাপুন, portfolio ও Instagram অ্যাকাউন্ট বেছে নিন। Token একবারই দেখায়, তখনই কপি করুন।</p>
                    </x-step>
                    <x-step title="Webhook বসান">
                        <p>একই পেজের <b>Configure webhooks</b> অংশে:</p>
                        @include('partials.webhook')
                        <p>Field চালু করুন: <code>messages</code>, <code>messaging_postbacks</code>, <code>messaging_seen</code>।</p>
                    </x-step>
                    <x-step title="সেভ করে কানেক্ট করুন">
                        <p><a href="{{ route('settings') }}#instagram">সেটিংসের Instagram অংশে</a> token সেভ করে <b>কানেক্ট ও যাচাই করুন</b> চাপুন। Account ID নিজে থেকেই বসে যাবে।</p>
                    </x-step>
                    <x-step title="পরীক্ষা করুন">
                        <p>Instagram অ্যাপে মেসেজের সেটিংস থেকে <b>Allow access to messages</b> চালু করুন। তারপর অন্য একটা Instagram অ্যাকাউন্ট থেকে DM দিন, সম্ভব হলে সেটাকেও Tester করে নিন।</p>
                        <p>Meta-র নিয়মে webhook পেতে অ্যাপ publish করা থাকতে হতে পারে। মেসেজ না এলে <a href="#live">সবার জন্য চালু</a> অংশ দেখুন।</p>
                    </x-step>
                </ol>
            </section>

            <section id="whatsapp" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold text-whatsapp">WhatsApp</h2>
                <p class="{{ $untested }}">এই ধাপগুলো Meta-র ডকুমেন্টেশন দেখে লেখা, আসল অ্যাকাউন্টে এখনো পরীক্ষা করা হয়নি। বোতামের নাম একটু আলাদা হতে পারে।</p>
                <ol class="steps">
                    <x-step title="API Setup খুলুন">
                        <p>Meta-তে <b>Use cases &gt; Connect with customers through WhatsApp &gt; Customize &gt; API Setup</b>। এখানে একটা টেস্ট নম্বর পাবেন।</p>
                        <p>নিজের চালু WhatsApp নম্বর এখনই যোগ করবেন না। আগে টেস্ট নম্বরে শিখে নিন।</p>
                    </x-step>
                    <x-step title="তিনটা মান কপি করুন">
                        <ul>
                            <li><b>Phone Number ID</b>: ফোন নম্বর নয়, আলাদা একটা ID</li>
                            <li><b>WhatsApp Business Account ID</b></li>
                            <li><b>Access Token</b>: এই পেজেরটা অল্প সময়েই শেষ হয়, শুধু পরীক্ষার জন্য</li>
                        </ul>
                    </x-step>
                    <x-step title="নিজের নম্বর যোগ করুন">
                        <p>টেস্ট নম্বর থেকে যাকে মেসেজ দেবেন, তার নম্বর প্রাপকের (To) তালিকায় যোগ করে কোড দিয়ে যাচাই করুন।</p>
                    </x-step>
                    <x-step title="Webhook বসান">
                        <p>WhatsApp-এর <b>Configuration</b> পেজে:</p>
                        @include('partials.webhook')
                        <p>তারপর <code>messages</code> field চালু করুন।</p>
                    </x-step>
                    <x-step title="সেভ করে কানেক্ট করুন">
                        <p><a href="{{ route('settings') }}#whatsapp">সেটিংসের WhatsApp অংশে</a> তিনটা মান সেভ করে <b>কানেক্ট ও যাচাই করুন</b> চাপুন। এরপর নিজের WhatsApp থেকে টেস্ট নম্বরে মেসেজ দিন।</p>
                    </x-step>
                    <x-step title="পরে স্থায়ী token বানান">
                        <p>Meta Business Settings-এর <b>System users</b>-এ একজন user বানিয়ে তাকে অ্যাপ আর WhatsApp অ্যাকাউন্টের অনুমতি দিন। তারপর <code>whatsapp_business_messaging</code> ও <code>whatsapp_business_management</code> permission দিয়ে token বানান।</p>
                    </x-step>
                </ol>
            </section>

            <section id="live" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold">সবার জন্য চালু করা</h2>
                <div class="guide-text space-y-3">
                    <p>শেখার সময় এটা লাগে না। তখন অ্যাপে যাদের role আছে (<b>App roles</b>), শুধু তাদের সাথে পরীক্ষা করুন। অচেনা কাস্টমারের মেসেজ পেতে লাগবে:</p>
                    <ul>
                        <li>Privacy policy URL আর Data deletion URL</li>
                        <li>App Review-এ <code>pages_messaging</code>-এর Advanced Access</li>
                        <li>Business verification। সবসময় সত্যি তথ্য দিন, বানানো কাগজ দিলে অ্যাকাউন্ট আটকে যেতে পারে</li>
                        <li>সবশেষে <b>Publish</b></li>
                    </ul>
                    <p><b>২৪ ঘণ্টার নিয়ম:</b> কাস্টমারের শেষ মেসেজের ২৪ ঘণ্টা পর Meta সাধারণ রিপ্লাই নেয় না। কাস্টমার আবার মেসেজ দিলে সময়টা নতুন করে শুরু হয়।</p>
                </div>
            </section>

            <section id="server" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold">সার্ভার</h2>
                <div class="guide-text space-y-3">
                    <p>সার্ভারের <code>.env</code> ফাইলে <code>APP_ENV=production</code> ও <code>APP_DEBUG=false</code> রাখুন।</p>
                    <p>cPanel-এর <b>Cron Jobs</b>-এ প্রতি মিনিটের জন্য এটা যোগ করুন। ব্যর্থ ডাউনলোড এটা আবার চেষ্টা করে:</p>
                    @php($cron = 'cd '.base_path().' && php artisan schedule:run >/dev/null 2>&1')
                    <div class="flex flex-wrap items-center gap-2">
                        <code class="min-w-0 flex-1">{{ $cron }}</code>
                        <button type="button" class="btn-quiet text-sm" data-copy="{{ $cron }}">কপি</button>
                    </div>
                </div>
            </section>

            <section id="help" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold">সমস্যা ও সমাধান</h2>
                <div class="guide-text divide-y divide-line">
                    @foreach ([
                        'Verify and save চাপলে error আসে' => 'Callback URL আর Verify token হুবহু কপি করেছেন কি না দেখুন। ঠিকানাটা https হতে হবে।',
                        'কানেক্টেড, কিন্তু মেসেজ আসে না' => 'Meta-তে messages field Subscribed আছে কি না দেখুন। তারপর App Secret আবার বসান, অন্য অ্যাপের Secret থাকলে সব মেসেজ বাতিল হয়।',
                        'নিজের মেসেজ আসে, অন্যদেরটা আসে না' => 'অ্যাপ এখনো সবার জন্য চালু হয়নি। App roles-এ তাদের যোগ করুন, অথবা “সবার জন্য চালু করা” অংশ দেখুন।',
                        'Token-এর মেয়াদ শেষ দেখায়' => 'Meta থেকে নতুন token বানিয়ে সেটিংসে সেভ করুন, তারপর আবার কানেক্ট চাপুন।',
                        'Instagram-এ (#200) disabled access দেখায়' => 'Instagram অ্যাপে মেসেজের সেটিংস থেকে Allow access to messages চালু করুন।',
                        'ভয়েস বা ছবিতে “ফাইল ডাউনলোড হচ্ছে” আটকে থাকে' => 'সার্ভার অংশের cron লাইনটা যোগ করা আছে কি না দেখুন।',
                        'ভয়েস রেকর্ড হয় না' => 'সাইটটা https দিয়ে খুলুন আর ব্রাউজারে মাইক্রোফোনের অনুমতি দিন।',
                        'নামের জায়গায় “Messenger কাস্টমার” দেখায়' => 'নাম পড়তে Meta-র আলাদা অনুমোদন (Business Asset User Profile Access) লাগে। চ্যাট তাতে আটকায় না।',
                    ] as $problem => $answer)
                        <details class="py-3">
                            <summary class="font-semibold">{{ $problem }}</summary>
                            <p class="mt-2">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>
    </main>
</x-layout>
