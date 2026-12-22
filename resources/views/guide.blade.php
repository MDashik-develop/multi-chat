@php($card = 'scroll-mt-4 rounded-lg border border-line bg-white p-5 sm:p-6')
@php($untested = 'mb-5 rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900')
<x-layout title="গাইড">
    <main class="min-h-0 flex-1 overflow-y-auto">
        <div class="mx-auto max-w-3xl space-y-6 p-4 pb-16 sm:p-6">
            <header>
                <h1 class="text-3xl font-semibold">চ্যানেল কানেক্ট করার গাইড</h1>
                <p class="mt-2 text-soft">আগে Meta অ্যাপ বানান, তারপর একটা একটা করে চ্যানেল জুড়ুন। Messenger দিয়ে শুরু করা সবচেয়ে সহজ।</p>
                <nav aria-label="সূচি" class="mt-4 flex flex-wrap gap-2">
                    @foreach (['app' => 'Meta অ্যাপ', 'messenger' => 'Messenger', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp', 'live' => 'অ্যাপ publish', 'server' => 'সার্ভার', 'help' => 'সমস্যা ও সমাধান'] as $id => $label)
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
                        <li>WhatsApp-এর জন্য আলাদা একটা ফোন নম্বর, যেটায় WhatsApp খোলা নেই</li>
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

            @php($ifNew = 'hidden group-has-[#ig-new:checked]:list-item')
            @php($ifLinked = 'hidden group-has-[#ig-linked:checked]:list-item')
            <section id="instagram" class="group {{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold text-instagram">Instagram</h2>
                <p class="mb-5 rounded-md bg-whatsapp/10 px-4 py-3 text-sm text-whatsapp">এই ধাপগুলো আসল অ্যাকাউন্টে করে মেলানো (ডিসেম্বর ২০২৬)।</p>

                <fieldset class="mb-6">
                    <legend class="mb-2 font-semibold">আপনার Instagram কি আগে থেকেই Facebook-এর সাথে জোড়া?</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (['ig-new' => ['না, জোড়া নেই', 'নতুন করে কানেক্ট করব'], 'ig-linked' => ['হ্যাঁ, জোড়া আছে', 'Page বা portfolio-তে আগে থেকেই আছে']] as $id => [$label, $hint])
                            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-line p-3 has-checked:border-brand has-checked:bg-brand/10">
                                <input class="mt-1.5 accent-brand" type="radio" name="ig-start" id="{{ $id }}" @checked($id === 'ig-new')>
                                <span><b class="block">{{ $label }}</b><span class="text-sm text-soft">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <ol class="steps">
                    <x-step title="Professional অ্যাকাউন্ট করুন">
                        <p>Instagram অ্যাপের সেটিংস থেকে অ্যাকাউন্টটা Business বা Creator-এ বদলে নিন। আগে থেকেই তাই থাকলে পরের ধাপে যান।</p>
                    </x-step>
                    <x-step :class="$ifNew" title="Business portfolio-তে যোগ করুন">
                        <p><a href="https://business.facebook.com/settings" target="_blank" rel="noopener">Meta Business Settings</a>-এ সেই portfolio বেছে নিন যেটায় আপনার Meta অ্যাপ আছে।</p>
                        <p><b>Accounts &gt; Instagram accounts &gt; Add</b> চেপে আপনার Instagram-এ লগইন করুন। Facebook Page লাগবে না।</p>
                        <p>শেষে “adding this profile to the People list?” সুইচটা <b>বন্ধ রেখেই</b> <b>Done</b> চাপুন।</p>
                    </x-step>
                    <x-step :class="$ifLinked" title="Portfolio-তে আছে কি না দেখুন">
                        <p><a href="https://business.facebook.com/settings" target="_blank" rel="noopener">Meta Business Settings</a>-এ আপনার Meta অ্যাপের portfolio বেছে <b>Accounts &gt; Instagram accounts</b> খুলুন।</p>
                        <ul>
                            <li><b>তালিকায় থাকলে:</b> কিছু করতে হবে না, পরের ধাপে যান।</li>
                            <li><b>না থাকলে:</b> শুধু Page-এর সাথে জোড়া আছে। <b>Add</b> চেপে Instagram-এ লগইন করে যোগ করুন।</li>
                            <li><b>অন্য portfolio-তে থাকলে:</b> আগে সেখান থেকে সরান, অথবা সেই portfolio দিয়েই Meta অ্যাপ বানান।</li>
                        </ul>
                    </x-step>
                    <x-step title="Unified login পেজ খুলুন">
                        <p>Meta-তে <b>Use cases &gt; Manage messaging &amp; content on Instagram &gt; Customize &gt; API setup with Unified login</b>।</p>
                        <p>পুরোনো ভিডিওতে “API setup with Instagram login” দেখাতে পারে, নতুন অ্যাপে সেটা আর নেই। Instagram আগে থেকে জোড়া থাকলেও “Facebook login”-টা নেবেন না।</p>
                    </x-step>
                    <x-step title="1. Configure your app">
                        <p>Configuration বানিয়ে সিলেক্ট করুন। পাশে <b>Instagram Login Compatible</b> আর <b>Selected</b> লেখা থাকবে।</p>
                        <p><b>Register a new redirect URL</b> ঘরে <code>{{ url('/') }}/</code> দিয়ে <b>Save</b> চাপুন। নিচের Login URL এখানে লাগবে না।</p>
                    </x-step>
                    <x-step title="2. Generate access tokens: Tester যোগ করুন">
                        <p><b>Add account</b> চাপলে role বাছার একটা বক্স আসবে।</p>
                        <ul>
                            <li>সবার নিচের <b>Instagram Tester</b> বেছে নিন। Administrator বা Tester নয়।</li>
                            <li>Instagram <b>username</b> লিখুন, সংখ্যার ID নয়। তালিকা থেকে বেছে <b>Add</b> চাপুন।</li>
                        </ul>
                    </x-step>
                    <x-step title="Instagram থেকে Accept করুন">
                        <p>ব্রাউজারে instagram.com-এ ওই অ্যাকাউন্টে ঢুকে <b>Settings &gt; Website permissions &gt; Apps and websites &gt; Tester Invites</b> থেকে <b>Accept</b> করুন।</p>
                    </x-step>
                    <x-step title="Token নিন">
                        <p>Meta-র পেজ রিফ্রেশ করে <b>Generate token</b> চাপুন, portfolio ও Instagram অ্যাকাউন্ট বেছে নিন। Token একবারই দেখায়, তখনই কপি করুন।</p>
                        <p>পাশের <b>Webhook Subscription</b> সুইচ <b>On</b> রাখুন।</p>
                    </x-step>
                    <x-step title="সেভ করে কানেক্ট করুন">
                        <p><a href="{{ route('settings') }}#instagram">সেটিংসের Instagram অংশে</a> token সেভ করে <b>কানেক্ট ও যাচাই করুন</b> চাপুন। “কানেক্টেড: @আপনার_নাম” দেখাবে, Account ID নিজে থেকেই বসবে।</p>
                    </x-step>
                    <x-step title="3. Configure webhooks">
                        <p>“কানেক্টেড” দেখালেও এটা না করলে মেসেজ আসবে না। এই দুইটা মান দিয়ে <b>Verify and save</b> চাপুন:</p>
                        @include('partials.webhook')
                        <p>সেভ হলে নিচে field-এর তালিকা আসবে। ডান পাশের <b>Subscribe</b> কলামে এই তিনটার সুইচ চালু করুন, লেখা বদলে <b>Subscribed</b> হবে:</p>
                        <ul>
                            <li><code>messages</code>: নতুন মেসেজ। এটা না থাকলে কিছুই আসবে না</li>
                            <li><code>messaging_postbacks</code>: বোতামে চাপ</li>
                            <li><code>messaging_seen</code>: মেসেজ দেখেছে কি না</li>
                        </ul>
                        <p>বাকিগুলো বন্ধ থাকুক। <b>4. Complete App Review</b> শুধু নিজের Instagram-এর জন্য হলে লাগে না।</p>
                    </x-step>
                    <x-step title="পরীক্ষা করুন">
                        <ul>
                            <li>আগে Meta-তে <code>messages</code>-এর পাশের <b>Test</b> চাপুন। ইনবক্সে <code>random_text</code> লেখা একটা চ্যাট এলে webhook ঠিক আছে। ওটা নমুনা, রিপ্লাই দেবেন না।</li>
                            <li>Instagram অ্যাপে মেসেজের সেটিংস থেকে <b>Allow access to messages</b> চালু করুন।</li>
                            <li><b>অন্য একটা</b> Instagram অ্যাকাউন্ট থেকে DM দিন। সেটাকেও Instagram Tester করে নিলে ভালো।</li>
                            <li>Instagram-এর <b>Requests</b> আর <b>Hidden requests</b> দেখুন। অচেনা কারও প্রথম মেসেজ সেখানে গেলে <b>Accept</b> করে তাকে আরেকটা মেসেজ দিতে বলুন।</li>
                            <li><a href="{{ route('inbox') }}">ইনবক্সে</a> মেসেজ এলে সেখান থেকে রিপ্লাই দিন।</li>
                        </ul>
                        <p>Test আসে কিন্তু আসল DM আসে না? অ্যাপ publish করা লাগতে পারে, <a href="#live">অ্যাপ publish</a> অংশ দেখুন।</p>
                    </x-step>
                </ol>
            </section>

            <section id="whatsapp" class="group {{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold text-whatsapp">WhatsApp</h2>
                <p class="{{ $untested }}">Meta-র ডিসেম্বর ২০২৬-এর ডকুমেন্টেশন দেখে লেখা, আসল অ্যাকাউন্টে এখনো পরীক্ষা করা হয়নি। বোতামের নাম একটু আলাদা হতে পারে।</p>

                <div class="guide-text mb-6 rounded-md border border-line p-4">
                    <h3 class="font-semibold">খরচ আগে জেনে নিন</h3>
                    <ul class="mt-2">
                        <li>কাস্টমারের পাঠানো মেসেজে কোনো খরচ নেই।</li>
                        <li>২৪ ঘণ্টার মধ্যে দেওয়া রিপ্লাই প্রতি নম্বরে <b>মাসে ১০০০টা ফ্রি</b>, তারপর টাকা লাগে। নিয়মটা ১ অক্টোবর ২০২৬ থেকে।</li>
                        <li>আসল নম্বরে Meta-র Billing-এ payment method যোগ করে রাখুন, না হলে ফ্রি সীমার পর মেসেজ যাবে না।</li>
                    </ul>
                    <p class="mt-2"><a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing" target="_blank" rel="noopener">Meta-র বর্তমান দাম দেখুন</a></p>
                </div>

                <fieldset class="mb-6">
                    <legend class="mb-2 font-semibold">কোন নম্বর ব্যবহার করবেন?</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (['wa-new' => ['নতুন নম্বর', 'যেটায় WhatsApp খোলা নেই। এটাই নিরাপদ'], 'wa-used' => ['চালু WhatsApp নম্বর', 'ফোনের WhatsApp অ্যাকাউন্ট মুছতে হবে']] as $id => [$label, $hint])
                            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-line p-3 has-checked:border-brand has-checked:bg-brand/10">
                                <input class="mt-1.5 accent-brand" type="radio" name="wa-start" id="{{ $id }}" @checked($id === 'wa-new')>
                                <span><b class="block">{{ $label }}</b><span class="text-sm text-soft">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <ol class="steps">
                    <x-step title="আগে অ্যাপ publish করুন">
                        <p>Publish করা না থাকলে Meta কোনো আসল মেসেজ পাঠায় না, নিজেরটাও না। <a href="#live">অ্যাপ publish</a> অংশের ধাপগুলো আগে শেষ করুন।</p>
                    </x-step>
                    <x-step class="hidden group-has-[#wa-new:checked]:list-item" title="নম্বর ঠিক করুন">
                        <p>এমন একটা নম্বর নিন যেটায় WhatsApp বা WhatsApp Business খোলা নেই, আর SMS বা কল আসে। এই নম্বরে পরে WhatsApp অ্যাপ খুলবেন না।</p>
                    </x-step>
                    <x-step class="hidden group-has-[#wa-used:checked]:list-item" title="ফোন থেকে WhatsApp অ্যাকাউন্ট মুছুন">
                        <p class="rounded-md bg-red-50 px-4 py-3 text-red-800">এতে ওই নম্বরের চ্যাট আর গ্রুপ হারাবে, আর নম্বরটা সাধারণ WhatsApp অ্যাপে চলবে না। ব্যক্তিগত নম্বর হলে এটা করবেন না।</p>
                        <ul>
                            <li>দরকারি চ্যাট আগে Export করে রাখুন, গ্রুপে অন্য কাউকে admin করুন।</li>
                            <li>WhatsApp-এ two-step verification চালু থাকলে PIN মনে রাখুন বা আগে বন্ধ করুন।</li>
                            <li>WhatsApp-এর <b>Settings &gt; Account &gt; Delete my account</b> থেকে মুছুন। শুধু অ্যাপ uninstall করলে হবে না।</li>
                            <li>কমপক্ষে ৫ মিনিট পর পরের ধাপে যান।</li>
                        </ul>
                    </x-step>
                    <x-step title="Meta-তে নম্বর যোগ করুন">
                        <p><b>Use cases &gt; Connect with customers through WhatsApp &gt; Customize &gt; Step 2. Production setup &gt; Register your WhatsApp phone number &gt; Add phone number</b>।</p>
                        <p>ব্যবসার নাম (display name) আর নম্বর দিয়ে SMS বা কলে আসা কোডটা বসান। নামটা আপনার আসল ব্যবসা বা নিজের নামের সাথে মিলিয়ে দিন, কাস্টমার এটাই দেখবে।</p>
                    </x-step>
                    <x-step title="স্থায়ী token বানান">
                        <p>একই পেজের <b>Send message &gt; Step 1: Generate token</b> থেকে নিন, সেখানে লেখা আছে এটা permanent। <b>Step 1. Try it out</b>-এর token নেবেন না, সেটা কয়েক ঘণ্টাতেই শেষ হয়।</p>
                        <details>
                            <summary class="text-brand underline">ওখানে না পেলে System user দিয়ে বানান</summary>
                            <ul class="mt-2">
                                <li><a href="https://business.facebook.com/settings/" target="_blank" rel="noopener">Business Settings</a>-এ <b>Users &gt; System users &gt; Add</b>, role <b>Admin</b>।</li>
                                <li><b>Assign assets</b> থেকে Full control দিন: App-এ <b>Manage app</b>, WhatsApp account-এ <b>Manage WhatsApp Business accounts</b>।</li>
                                <li><b>Generate token</b>-এ অ্যাপ ও মেয়াদ বেছে এই permission দিন: <code>business_management</code>, <code>whatsapp_business_management</code>, <code>whatsapp_business_messaging</code>।</li>
                            </ul>
                        </details>
                    </x-step>
                    <x-step title="তিনটা মান সেভ করুন">
                        <p><a href="{{ route('settings') }}#whatsapp">সেটিংসের WhatsApp অংশে</a> দিন:</p>
                        <ul>
                            <li><b>Phone Number ID</b>: আসল নম্বরেরটা, +1 555 টেস্ট নম্বরেরটা নয়</li>
                            <li><b>Messaging account ID</b>: যে অ্যাকাউন্টে আসল নম্বরটা আছে। টেস্ট অ্যাকাউন্টের ID আলাদা হতে পারে</li>
                            <li><b>Access Token</b>: আগের ধাপের স্থায়ী token</li>
                        </ul>
                    </x-step>
                    <x-step title="Webhook বসান">
                        <p><b>Step 2. Production setup &gt; Configure Webhooks</b>-এ এই দুইটা মান দিয়ে <b>Verify and save</b> চাপুন। Client certificate সুইচ বন্ধ থাকুক।</p>
                        @include('partials.webhook')
                        <p>field-এর তালিকায় <code>messages</code> চালু আছে কি না দেখুন। সব মেসেজ, ছবি, ভয়েস আর “পৌঁছেছে/দেখেছে” খবর এটা দিয়েই আসে।</p>
                    </x-step>
                    <x-step title="নম্বর register করুন">
                        <p>শুধু Meta-তে যোগ করলেই নম্বর চালু হয় না। <a href="{{ route('settings') }}#whatsapp">সেটিংসে</a> <b>আসল নম্বর register করুন</b> অংশে ৬ সংখ্যার PIN দিয়ে <b>Register করুন</b> চাপুন।</p>
                        <p>PIN-টা লিখে রাখুন, পরে নম্বর সরাতে লাগবে। ৭২ ঘণ্টায় ১০ বারের বেশি চেষ্টা করলে Meta নম্বর আটকে দেয়।</p>
                        <p>“কানেক্টেড” দেখালে নম্বর চালু।</p>
                    </x-step>
                    <x-step title="Payment method যোগ করুন">
                        <p>একই পেজের <b>Add payment</b> থেকে কার্ড যোগ করুন। মাসের ফ্রি ১০০০ রিপ্লাই পার হলে এটা ছাড়া মেসেজ যাবে না।</p>
                    </x-step>
                    <x-step title="পরীক্ষা করুন">
                        <p>অন্য একটা ফোনের WhatsApp থেকে এই নম্বরে মেসেজ দিন। <a href="{{ route('inbox') }}">ইনবক্সে</a> এলে লেখা, ছবি আর ভয়েস দিয়ে রিপ্লাই করে দেখুন পৌঁছায় কি না।</p>
                        <p>Meta-র field তালিকার <b>Test</b> বোতাম দিয়ে দেখবেন না। ওটা অন্য নম্বরের নমুনা পাঠায়, তাই ইনবক্সে আসে না।</p>
                    </x-step>
                </ol>
            </section>

            <section id="live" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold">অ্যাপ publish করা</h2>
                <p class="mb-5 text-soft">WhatsApp-এর জন্য এটা লাগবেই। Messenger আর Instagram-এ অচেনা কাস্টমারের মেসেজ পেতেও লাগে।</p>
                <ol class="steps">
                    <x-step title="নাম ও ইমেইল দিন">
                        <p><a href="{{ route('settings') }}#app">সেটিংসের Meta অ্যাপ অংশে</a> ব্যবসা বা মালিকের নাম আর যোগাযোগের ইমেইল সেভ করুন। নিচের পেজ দুটোতে এগুলো দেখাবে।</p>
                        @unless ($hasContact)<p class="font-semibold text-red-700">এখনো দেওয়া হয়নি।</p>@endunless
                    </x-step>
                    <x-step title="দুইটা লিংক Meta-তে বসান">
                        <p><b>App settings &gt; Basic</b>-এ এগুলো দিয়ে <b>Save changes</b> চাপুন। Data deletion-এ দুইটা অপশন থাকলে instructions URL-টা নিন।</p>
                        @include('partials.webhook', ['webhook' => $legal])
                        <p>App icon বা Category চাইলে সেগুলোও দিন।</p>
                    </x-step>
                    <x-step title="Publish চাপুন">
                        <p>বাঁ পাশের <b>Publish</b> পেজে গিয়ে নিচের <b>Publish</b> বোতাম চাপুন।</p>
                        <p>বোতাম চালু না হলে ওই পেজে কী বাকি আছে দেখুন। Business verification চাইলে নিজের সত্যি তথ্য দিন, ব্যক্তি হিসেবেও করা যায়। বানানো কাগজ দিলে অ্যাকাউন্ট আটকে যেতে পারে।</p>
                    </x-step>
                </ol>
                <div class="guide-text mt-6 space-y-3">
                    <p><b>অচেনা কাস্টমারের Messenger মেসেজ:</b> publish-এর পাশাপাশি App Review-এ <code>pages_messaging</code>-এর Advanced Access লাগে।</p>
                    <p><b>২৪ ঘণ্টার নিয়ম:</b> কাস্টমারের শেষ মেসেজের ২৪ ঘণ্টা পর Meta সাধারণ রিপ্লাই নেয় না। কাস্টমার আবার মেসেজ দিলে সময়টা নতুন করে শুরু হয়।</p>
                    <p><b>কেউ তথ্য মুছতে বললে:</b> তার চ্যাট খুলে কাস্টমারের তথ্যের নিচে <b>চ্যাট ও সব তথ্য মুছুন</b> চাপুন।</p>
                </div>
            </section>

            <section id="server" class="{{ $card }}">
                <h2 class="mb-3 text-2xl font-semibold">সার্ভার</h2>
                <div class="guide-text space-y-3">
                    <p>আসল কাস্টমার আসার আগে এগুলো মিলিয়ে নিন:</p>
                    <ul>
                        <li>সার্ভারের <code>.env</code>-এ <code>APP_ENV=production</code> ও <code>APP_DEBUG=false</code>, তারপর <code>php artisan config:clear</code>@if (config('app.debug'))<b class="text-red-700"> (এখন debug চালু আছে, বন্ধ করুন)</b>@endif</li>
                        <li>সব admin-এর শক্ত পাসওয়ার্ড</li>
                        <li>ডাটাবেস, <code>storage/app/private</code> আর <code>.env</code>-এর নিয়মিত ব্যাকআপ। <code>APP_KEY</code> হারালে সেভ করা token আর পড়া যাবে না</li>
                    </ul>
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
                        'নিজের মেসেজ আসে, অন্যদেরটা আসে না' => 'অ্যাপ এখনো সবার জন্য চালু হয়নি। App roles-এ তাদের যোগ করুন, অথবা “অ্যাপ publish করা” অংশ দেখুন।',
                        'Token-এর মেয়াদ শেষ দেখায়' => 'Meta থেকে নতুন token বানিয়ে সেটিংসে সেভ করুন, তারপর আবার কানেক্ট চাপুন।',
                        'Tester যোগ করতে গেলে “could not be resolved to a valid user ID or name” আসে' => 'Administrator সিলেক্ট করা আছে। সবার নিচের Instagram Tester বেছে, ID-র বদলে username দিন।',
                        'Instagram-এর মেসেজ Hidden requests-এ চলে যায়' => 'Instagram নিজেই অচেনা বা সন্দেহজনক মেসেজ সেখানে পাঠায়। Accept করুন, আর Instagram-এর Settings-এ Hidden Words থেকে রিকোয়েস্ট ফিল্টার বন্ধ করে দেখুন।',
                        'WhatsApp কানেক্টেড, কিন্তু মেসেজ আসে না' => 'Phone Number ID ঠিক আছে কি না দেখুন। অন্য নম্বরের ID থাকলে মেসেজ বাদ পড়ে। তারপর অ্যাপ publish করা আছে কি না আর Step 2-এ messages চালু আছে কি না দেখুন।',
                        'WhatsApp-এ “নম্বরটা এখনো চালু নয়” দেখায়' => 'সেটিংসের WhatsApp অংশে PIN দিয়ে নম্বরটা register করুন।',
                        'WhatsApp কয়েক ঘণ্টা পর কাজ করা বন্ধ করে' => 'Step 1-এর অস্থায়ী token-এর মেয়াদ শেষ। WhatsApp অংশের “স্থায়ী token বানান” ধাপটা করুন।',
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
