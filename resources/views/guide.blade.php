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
                        <p>Test আসে কিন্তু আসল DM আসে না? অ্যাপ publish করা লাগতে পারে, <a href="#live">সবার জন্য চালু</a> অংশ দেখুন।</p>
                    </x-step>
                </ol>
            </section>

            <section id="whatsapp" class="{{ $card }}">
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

                <h3 class="mb-4 text-lg font-semibold">টেস্ট নম্বর দিয়ে শুরু</h3>
                <ol class="steps">
                    <x-step title="API Setup খুলুন">
                        <p>Meta-তে <b>Use cases &gt; Connect with customers through WhatsApp &gt; Customize</b>। <b>Quickstart</b> পেজ এলে <b>Start using the API</b> চাপুন, <b>API Setup</b> খুলবে।</p>
                        <p>নিজের চালু WhatsApp নম্বর এখানে যোগ করবেন না। Meta একটা টেস্ট নম্বর দেবে, সেটাই নিন।</p>
                    </x-step>
                    <x-step title="Messaging account বেছে নিন">
                        <p>তালিকা থেকে একটা বেছে নিন, না থাকলে <b>Create a WhatsApp Business account</b> চাপুন।</p>
                    </x-step>
                    <x-step title="তিনটা মান কপি করুন">
                        <ul>
                            <li><b>Phone number ID</b>: টেস্ট নম্বরের নিচে থাকে। এটা ফোন নম্বর নয়</li>
                            <li><b>Messaging account ID</b>: আগে এর নাম ছিল WhatsApp Business Account ID</li>
                            <li><b>Access token</b>: <b>Generate access token</b> চেপে নিন। এটা কয়েক ঘণ্টাতেই শেষ হয়, শুধু পরীক্ষার জন্য</li>
                        </ul>
                    </x-step>
                    <x-step title="সেভ করে কানেক্ট করুন">
                        <p><a href="{{ route('settings') }}#whatsapp">সেটিংসের WhatsApp অংশে</a> তিনটা মান সেভ করে <b>কানেক্ট ও যাচাই করুন</b> চাপুন।</p>
                    </x-step>
                    <x-step title="Webhook বসান">
                        <p>একই Customize মেনুর <b>Configuration</b> পেজে এই দুইটা মান দিয়ে <b>Verify and save</b> চাপুন:</p>
                        @include('partials.webhook')
                        <p>তারপর field-এর তালিকায় শুধু <code>messages</code> চালু করুন। মেসেজ আর “পৌঁছেছে/দেখেছে” খবর, দুটোই এটা দিয়ে আসে।</p>
                    </x-step>
                    <x-step title="নিজের ফোনে প্রথম মেসেজ পাঠান">
                        <p><b>API Setup</b>-এ ফিরে <b>From</b>-এ টেস্ট নম্বর আর <b>To</b>-তে নিজের WhatsApp নম্বর দিন। নম্বর যাচাই করতে বললে কোডটা বসান, তারপর <b>Send message</b> চাপুন।</p>
                    </x-step>
                    <x-step title="পরীক্ষা করুন">
                        <p>ফোনে আসা ওই মেসেজের চ্যাটে কিছু লিখে পাঠান। কয়েক সেকেন্ডে <a href="{{ route('inbox') }}">ইনবক্সে</a> আসবে, সেখান থেকে রিপ্লাই দিন।</p>
                        <p>Meta-র field তালিকার <b>Test</b> বোতাম দিয়ে WhatsApp পরীক্ষা করবেন না। ওটা অন্য একটা নম্বরের নমুনা পাঠায়, তাই ইনবক্সে দেখায় না।</p>
                    </x-step>
                </ol>

                <h3 class="mt-8 mb-4 text-lg font-semibold">সব চললে স্থায়ী token বানান</h3>
                <ol class="steps">
                    <x-step title="System user বানান">
                        <p><a href="https://business.facebook.com/settings/" target="_blank" rel="noopener">Business Settings</a>-এ <b>Users &gt; System users &gt; Add</b>। একটা নাম দিয়ে role <b>Admin</b> নিন।</p>
                    </x-step>
                    <x-step title="অনুমতি দিন">
                        <p>System user-টা বেছে <b>Assign assets</b> চাপুন, তারপর Full control অংশে:</p>
                        <ul>
                            <li>আপনার <b>App</b>: <b>Manage app</b></li>
                            <li>আপনার <b>WhatsApp account</b>: <b>Manage WhatsApp Business accounts</b></li>
                        </ul>
                    </x-step>
                    <x-step title="Token বানিয়ে বদলে দিন">
                        <p><b>Generate token</b> চেপে অ্যাপ আর মেয়াদ বেছে নিন। এই তিনটা permission দিন: <code>business_management</code>, <code>whatsapp_business_management</code>, <code>whatsapp_business_messaging</code>।</p>
                        <p>নতুন token <a href="{{ route('settings') }}#whatsapp">সেটিংসে</a> সেভ করে আবার <b>কানেক্ট ও যাচাই করুন</b> চাপুন।</p>
                    </x-step>
                </ol>

                <div class="guide-text mt-8 space-y-2">
                    <h3 class="text-lg font-semibold">পরে আসল নম্বর যোগ করতে চাইলে</h3>
                    <ul>
                        <li>নম্বরটা আপনার হতে হবে, আর তাতে SMS বা কল আসতে হবে।</li>
                        <li>যে নম্বরে এখন WhatsApp বা WhatsApp Business অ্যাপ চলছে, সেটা আগে অ্যাপ থেকে মুছতে হয়। তাই <b>নতুন একটা নম্বর নেওয়াই নিরাপদ</b>।</li>
                        <li>যাচাইয়ের পর নম্বরটা ৬ সংখ্যার PIN দিয়ে API-তে register করতে হয়।</li>
                    </ul>
                </div>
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
                        'Tester যোগ করতে গেলে “could not be resolved to a valid user ID or name” আসে' => 'Administrator সিলেক্ট করা আছে। সবার নিচের Instagram Tester বেছে, ID-র বদলে username দিন।',
                        'Instagram-এর মেসেজ Hidden requests-এ চলে যায়' => 'Instagram নিজেই অচেনা বা সন্দেহজনক মেসেজ সেখানে পাঠায়। Accept করুন, আর Instagram-এর Settings-এ Hidden Words থেকে রিকোয়েস্ট ফিল্টার বন্ধ করে দেখুন।',
                        'WhatsApp কানেক্টেড, কিন্তু মেসেজ আসে না' => 'Phone Number ID ঠিক আছে কি না দেখুন। অন্য নম্বরের ID থাকলে মেসেজ বাদ পড়ে। তারপর Configuration পেজে messages চালু আছে কি না দেখুন।',
                        'WhatsApp কয়েক ঘণ্টা পর কাজ করা বন্ধ করে' => 'API Setup-এর অস্থায়ী token-এর মেয়াদ শেষ। WhatsApp অংশের শেষের দিকে স্থায়ী token বানানোর ধাপ আছে।',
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
