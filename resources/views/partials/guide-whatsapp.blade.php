<p class="mb-5 rounded-md bg-whatsapp/10 px-4 py-3 text-sm text-whatsapp">নিজের আসল নম্বর দিয়ে করার নিয়ম, ধাপগুলো আসল অ্যাকাউন্টে করে মেলানো (ডিসেম্বর ২০২৬)। কোথাও আটকালে সেই ধাপের নিচের তীর চিহ্নে চাপুন।</p>

<div class="guide-text mb-8 rounded-md border border-line p-4">
    <h3 class="font-semibold">শুরুর আগে হাতে রাখুন</h3>
    <ul class="mt-2">
        <li>একটা ফোন নম্বর, যেটায় <b>WhatsApp খোলা নেই</b> আর SMS বা কল আসে</li>
        <li>পরীক্ষার জন্য আরেকটা ফোন, যেটায় WhatsApp চলে</li>
        <li><a href="#app">Meta অ্যাপ</a> অংশের কাজ শেষ করা</li>
    </ul>
</div>

<ol class="steps">
    <x-step title="নম্বর ঠিক করুন">
        <p>নতুন একটা SIM নেওয়াই সবচেয়ে নিরাপদ। এই নম্বরে পরে ফোনে WhatsApp অ্যাপ খুলবেন না।</p>
        <x-fix title="আমার চালু WhatsApp নম্বরটাই দিতে চাই">
            <p class="text-danger">তাহলে আগে ফোনের WhatsApp অ্যাকাউন্ট মুছতে হবে। ওই নম্বরের চ্যাট আর গ্রুপ হারাবে, আর নম্বরটা WhatsApp অ্যাপে চলবে না। ব্যক্তিগত নম্বর হলে করবেন না।</p>
            <ul>
                <li>দরকারি চ্যাট Export করুন, গ্রুপে অন্য কাউকে admin করুন।</li>
                <li>WhatsApp-এর <b>Settings &gt; Account &gt; Delete my account</b> থেকে মুছুন। শুধু uninstall করলে হবে না।</li>
                <li>কমপক্ষে ৫ মিনিট পর পরের ধাপে যান।</li>
            </ul>
        </x-fix>
        <x-fix title="আমার ব্যক্তিগত নম্বর বা গ্রুপের মেসেজও কি এখানে আসবে?">
            <p>না। শুধু এখানে যোগ করা নম্বরে পাঠানো মেসেজ আসবে। ফোনের অন্য নম্বর আর গ্রুপ আগের মতোই থাকবে।</p>
        </x-fix>
    </x-step>

    <x-step title="WhatsApp-এর Production setup খুলুন">
        <p><a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">Meta App Dashboard</a>-এ অ্যাপ খুলে যান: <b>Use cases &gt; Connect with customers through WhatsApp &gt; Customize &gt; Basic setup &gt; Step 2. Production setup</b>।</p>
        <p>পরের কয়েকটা ধাপ এই এক পেজেই। <b>Step 1. Try it out</b> শুধু Meta-র পরীক্ষার নম্বরের জন্য, ওটা লাগবে না।</p>
        <x-fix title="“API Setup” বা “Start using the API” খুঁজে পাচ্ছি না">
            <p>ওগুলো পুরোনো মেনুর নাম। নতুন মেনুতে বাঁ পাশে <b>Basic setup</b>-এর নিচে <b>Step 1, Step 2, Step 3</b> থাকে। আপনার লাগবে <b>Step 2. Production setup</b>।</p>
        </x-fix>
        <x-fix title="Business Settings-এ “No WhatsApp accounts added” দেখায়">
            <p>নম্বর যোগ করার আগে এটাই স্বাভাবিক। ওখানে <b>Add</b> চাপবেন না, নম্বর Step 2 থেকেই যোগ করুন।</p>
        </x-fix>
    </x-step>

    <x-step title="Webhook বসান">
        <p><b>Configure Webhooks</b> খুলে এই দুইটা মান দিয়ে <b>Verify and save</b> চাপুন:</p>
        @include('partials.webhook')
        <p>তারপর field-এর তালিকায় <code>messages</code> <b>Subscribed</b> আছে কি না দেখুন।</p>
        <x-fix title="“Attach a client certificate” সুইচটা চালু করব?">
            <p>না, বন্ধ রাখুন। এর জন্য সার্ভারে আলাদা সেটআপ লাগে। মেসেজ আসল কি না, MultiChat সেটা App Secret দিয়েই যাচাই করে।</p>
        </x-fix>
        <x-fix title="এতগুলো field, কোনটা চালু করব?">
            <p>শুধু <code>messages</code> দরকার। লেখা, ছবি, ভয়েস, ভিডিও, ফাইল আর “পৌঁছেছে/দেখেছে” খবর, সব এটা দিয়েই আসে।</p>
            <p>আগে থেকে চালু থাকা অন্যগুলো (<code>account_update</code>, <code>security</code> ইত্যাদি) থাকলে ক্ষতি নেই। <code>group_</code> দিয়ে শুরুগুলো বন্ধ রাখুন।</p>
        </x-fix>
    </x-step>

    <x-step title="নিজের নম্বর যোগ করুন">
        <p><b>Register your WhatsApp phone number &gt; Add phone number</b> চাপুন। ব্যবসার নাম আর নম্বর দিয়ে SMS বা কলে আসা কোডটা বসান। শেষ হলে পাশে সবুজ টিক আসবে।</p>
        <p>নামটা কাস্টমার দেখবে, তাই আসল ব্যবসার নাম বা নিজের নাম দিন।</p>
        <x-fix title="নম্বরটা নিচ্ছে না">
            <ul>
                <li>নম্বরে WhatsApp বা WhatsApp Business খোলা থাকলে আগে সেই অ্যাকাউন্ট মুছুন।</li>
                <li>সবে মুছে থাকলে ৫ মিনিট পর আবার চেষ্টা করুন।</li>
                <li>SMS না এলে কলের অপশনটা নিন।</li>
            </ul>
        </x-fix>
    </x-step>

    <x-step title="স্থায়ী token বানান">
        <p>একই পেজে <b>Send message &gt; Step 1: Generate token</b> চেপে token বানিয়ে পাশের কপি আইকনে চাপুন।</p>
        <p class="rounded-md bg-danger-soft px-4 py-3 text-danger">এই token দিয়ে যে কেউ আপনার নম্বর থেকে মেসেজ পাঠাতে পারে। পাশের <b>Code</b> ট্যাবেও পুরো token দেখা যায়, তাই স্ক্রিনশট দেওয়ার আগে ঢেকে নিন।</p>
        <x-fix title="Token তৈরি হচ্ছে না">
            <p>System user দিয়ে বানান:</p>
            <ul>
                <li><a href="https://business.facebook.com/settings/" target="_blank" rel="noopener">Business Settings</a>-এ <b>Users &gt; System users &gt; Add</b>, role <b>Admin</b>।</li>
                <li><b>Assign assets</b> থেকে Full control দিন: App-এ <b>Manage app</b>, WhatsApp account-এ <b>Manage WhatsApp Business accounts</b>।</li>
                <li><b>Generate token</b>-এ এই permission দিন: <code>business_management</code>, <code>whatsapp_business_management</code>, <code>whatsapp_business_messaging</code>।</li>
            </ul>
        </x-fix>
        <x-fix title="Token অন্য কেউ দেখে ফেলেছে">
            <p><b>Business Settings &gt; System users</b>-এ token-এর user বেছে <b>Revoke tokens</b> চাপুন, নতুন token বানিয়ে সেটিংসে সেভ করে আবার কানেক্ট করুন। একই user দিয়ে বানানো অন্য token-ও বন্ধ হবে, সেগুলোও বদলে নিন।</p>
        </x-fix>
        <x-fix title="কয়েক ঘণ্টা পর token কাজ করে না">
            <p>আপনি <b>Step 1. Try it out</b>-এর token নিয়েছেন, সেটা অল্প সময়ের জন্য। <b>Step 2. Production setup</b>-এর স্থায়ী token নিন।</p>
        </x-fix>
    </x-step>

    <x-step title="Phone Number ID নিন">
        <p>একই জায়গায় <b>Step 2: Send a message</b> অংশে:</p>
        <ul>
            <li><b>From</b>-এ নিজের নম্বরটা বেছে নিন।</li>
            <li>ডান পাশে QR code-এর পাশের <b>Code</b> ট্যাবে চাপুন।</li>
            <li><code>/v25.0/</code> আর <code>/messages</code>-এর মাঝের লম্বা সংখ্যাটা কপি করুন।</li>
        </ul>
        <p class="rounded-md bg-ground px-3 py-2 font-mono text-sm break-all">https://graph.facebook.com/v25.0/<mark class="rounded bg-warn-soft px-1 text-warn font-semibold">123456789012345</mark>/messages</p>
        <p class="text-sm text-soft">সংখ্যাটা দুই লাইনে ভেঙে দেখালে পুরোটাই নিন। <code>v25.0</code>-এর জায়গায় অন্য version-ও থাকতে পারে।</p>
        <x-fix title="ফোন নম্বর আর Phone Number ID কি একই?">
            <p>না। Phone Number ID হলো Meta-র দেওয়া আলাদা একটা সংখ্যা। ঘরটায় ফোন নম্বর বসালে কাজ করবে না।</p>
        </x-fix>
    </x-step>

    <x-step title="Messaging account ID নিন">
        <p><a href="https://business.facebook.com/settings/" target="_blank" rel="noopener">Business Settings</a>-এ আপনার portfolio বেছে <b>Accounts &gt; Messaging accounts</b> খুলুন। নিজের নামের অ্যাকাউন্টে চাপলে উপরে <b>ID: …</b> দেখাবে, সেটা কপি করুন।</p>
        <x-fix title="দুইটা অ্যাকাউন্ট দেখাচ্ছে, কোনটা নেব?">
            <p><b>Test Messaging Account</b> নেবেন না। যেটায় আপনার নিজের নম্বর আছে সেটা নিন। নিশ্চিত হতে অ্যাকাউন্টের <b>WhatsApp accounts</b> ট্যাব দেখুন।</p>
        </x-fix>
    </x-step>

    <x-step title="MultiChat-এ সেভ করে কানেক্ট করুন">
        <p><a href="{{ route('settings') }}#whatsapp">সেটিংসের WhatsApp অংশে</a> <b>Phone Number ID</b>, <b>Messaging account ID</b> আর <b>Access Token</b> বসিয়ে <b>সেভ করুন</b>, তারপর <b>কানেক্ট ও যাচাই করুন</b> চাপুন। “কানেক্টেড” দেখালে নম্বর চালু।</p>
        <x-fix title="“নম্বরটা এখনো চালু নয়” দেখায়">
            <p>সেটিংসের একই অংশে <b>আসল নম্বর register করুন</b>-এ ৬ সংখ্যার PIN দিয়ে <b>Register করুন</b> চাপুন। আগে PIN দেওয়া না থাকলে নতুন একটা ঠিক করে লিখে রাখুন।</p>
            <p>৭২ ঘণ্টায় ১০ বারের বেশি চেষ্টা করলে Meta নম্বরটা আটকে দেয়।</p>
        </x-fix>
        <x-fix title="লাল error আসে">
            <ul>
                <li><b>190:</b> token ভুল বা মেয়াদ শেষ। আবার কপি করুন।</li>
                <li><b>100:</b> কোনো একটা ID ভুল, অথবা token-এর ওই অ্যাকাউন্টে অনুমতি নেই।</li>
            </ul>
        </x-fix>
    </x-step>

    <x-step title="অ্যাপ publish করুন">
        <p>Publish না করা পর্যন্ত Meta কোনো আসল মেসেজ পাঠায় না, আপনার নিজেরটাও না। <a href="#live">অ্যাপ publish</a> অংশের ধাপগুলো শেষ করুন।</p>
        <x-fix title="কানেক্টেড দেখায়, কিন্তু ইনবক্সে মেসেজ আসে না">
            <ul>
                <li>Meta-র বাঁ মেনুতে <b>Publish</b>-এর পাশে <b>Unpublished</b> লেখা থাকলে সেটাই কারণ।</li>
                <li><code>messages</code> field Subscribed আছে কি না দেখুন।</li>
                <li>সেটিংসের Phone Number ID আপনার নিজের নম্বরের কি না মিলিয়ে দেখুন।</li>
            </ul>
        </x-fix>
    </x-step>

    <x-step title="পরীক্ষা করুন">
        <p>অন্য ফোনের WhatsApp থেকে <b>আগে আপনার নতুন নম্বরে</b> “hello” পাঠান। Meta-র পেজের QR code স্ক্যান করেও পাঠানো যায়। <a href="{{ route('inbox') }}">ইনবক্সে</a> এলে লেখা, ছবি আর ভয়েস দিয়ে রিপ্লাই করে দেখুন।</p>
        <x-fix title="Meta থেকে “Test message sent” দেখায়, কিন্তু ফোনে কিছু আসে না">
            <p>WhatsApp-এ সাধারণ মেসেজে কাস্টমারকেই আগে লিখতে হয়। ফোন থেকে আগে একটা মেসেজ দিন, তারপর ২৪ ঘণ্টা রিপ্লাই যাবে।</p>
        </x-fix>
        <x-fix title="Meta-র “Test” বোতাম চাপলে ইনবক্সে কিছু আসে না">
            <p>ওটা অন্য একটা নম্বরের নমুনা পাঠায়, তাই MultiChat বাদ দেয়। আসল ফোন থেকে পরীক্ষা করুন।</p>
        </x-fix>
        <x-fix title="রিপ্লাই বক্স বন্ধ হয়ে গেছে">
            <p>কাস্টমারের শেষ মেসেজের পর ২৪ ঘণ্টা পার হয়েছে। সে আবার লিখলে বক্স খুলে যাবে। এর পরে নিজে থেকে লিখতে template মেসেজ লাগে, MultiChat-এ সেটা এখনো নেই।</p>
        </x-fix>
    </x-step>

    <x-step title="Payment method যোগ করুন">
        <p><b>Step 2. Production setup &gt; Add payment</b> থেকে কার্ড যোগ করুন। মাসের ফ্রি ১০০০ রিপ্লাইয়ের জন্য কার্ড লাগে না, কিন্তু তারপর কার্ড ছাড়া রিপ্লাই পৌঁছাবে না।</p>
    </x-step>
</ol>

<div class="guide-text mt-10 space-y-4" id="whatsapp-pricing">
    <h3 class="text-xl font-semibold">খরচ কত?</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <caption class="mb-2 text-left text-sm text-soft">বাংলাদেশের (+880) কাস্টমারের জন্য Meta-র রেট, ১ অক্টোবর ২০২৬ থেকে</caption>
            <thead class="border-b border-line text-sm text-soft">
                <tr><th class="py-2 pr-4 font-normal">মেসেজ</th><th class="py-2 font-normal whitespace-nowrap">প্রতিটার দাম</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                <tr><td class="py-2 pr-4">কাস্টমারের পাঠানো মেসেজ</td><td class="py-2 font-semibold text-whatsapp">ফ্রি</td></tr>
                <tr><td class="py-2 pr-4">২৪ ঘণ্টার মধ্যে আপনার রিপ্লাই, মাসে প্রথম ১০০০টা</td><td class="py-2 font-semibold text-whatsapp">ফ্রি</td></tr>
                <tr><td class="py-2 pr-4">১০০০-এর পরের রিপ্লাই</td><td class="py-2 font-semibold">$0.0037</td></tr>
                <tr><td class="py-2 pr-4">Utility template <span class="text-sm text-soft">(অর্ডারের খবর)</span></td><td class="py-2 font-semibold">$0.0037</td></tr>
                <tr><td class="py-2 pr-4">Authentication template <span class="text-sm text-soft">(OTP)</span></td><td class="py-2 font-semibold">$0.0037</td></tr>
                <tr><td class="py-2 pr-4">Marketing template <span class="text-sm text-soft">(অফার)</span></td><td class="py-2 font-semibold">$0.0732</td></tr>
            </tbody>
        </table>
    </div>
    <p class="rounded-md bg-ground px-4 py-3"><b>উদাহরণ:</b> মাসে ৫০০০ রিপ্লাই দিলে ১০০০টা ফ্রি, বাকি ৪০০০ × $0.0037 = <b>$14.80</b>।</p>
    <x-fix title="১০০০ মানে কি ১০০০ জন কাস্টমার?">
        <p>না, আপনার পাঠানো ১০০০টা রিপ্লাই মেসেজ। একজনকে ৫টা রিপ্লাই দিলে ৫টা গোনা হয়। ছবি আর লেখা একসাথে পাঠালে MultiChat দুইটা আলাদা মেসেজ পাঠায়।</p>
        <p>হিসাবটা প্রতি নম্বরে আলাদা, আর প্রতি মাসে নতুন করে শুরু হয়। বেঁচে যাওয়া মেসেজ পরের মাসে যোগ হয় না।</p>
    </x-fix>
    <x-fix title="কোন মেসেজে টাকা কাটে না?">
        <p>যেগুলো পৌঁছায়নি সেগুলোতে টাকা লাগে না, শুধু পৌঁছানো মেসেজ গোনা হয়।</p>
    </x-fix>
    <x-fix title="টাকায় বিল দেওয়া যায়?">
        <p>Meta-র বিলের মুদ্রার তালিকায় টাকা (BDT) নেই, তাই ডলারে লেনদেন করা যায় এমন কার্ড লাগবে। অন্য দেশের কাস্টমারের রেট আলাদা।</p>
    </x-fix>
    <p class="text-sm text-soft">দাম বদলাতে পারে। হিসাব করার আগে <a href="https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing" target="_blank" rel="noopener">Meta-র বর্তমান রেট</a> দেখে নিন।</p>
</div>

<div class="guide-text mt-10">
    <h3 class="text-xl font-semibold">আসল কাস্টমার আসার আগে মিলিয়ে নিন</h3>
    <ul class="mt-3">
        <li>অ্যাপ publish করা, আর <a href="{{ route('privacy') }}">Privacy পেজে</a> নাম ও ইমেইল দেওয়া</li>
        <li>স্থায়ী token বসানো, কেউ সেটা দেখেনি</li>
        <li>PIN দিয়ে থাকলে নিরাপদ জায়গায় লেখা</li>
        <li>Payment method যোগ করা</li>
        <li><a href="#server">সার্ভার</a> অংশের debug, পাসওয়ার্ড, cron আর ব্যাকআপ ঠিক করা</li>
    </ul>
</div>
