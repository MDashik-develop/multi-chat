<x-legal title="Privacy Policy">
    <p class="text-soft">Last updated: 23 December 2026</p>
    <p>{{ config('app.name') }} is a shared inbox used by {{ $owner }} (“we”) to read and answer messages that people send to our Facebook Page, Instagram account and WhatsApp number.</p>

    <h2>Information we collect</h2>
    <p>When you message us, Meta sends us:</p>
    <ul>
        <li>your messages, and any photos, voice messages, videos or files you attach</li>
        <li>your name, username and profile picture, where available, and an ID that identifies you on that service</li>
        <li>your phone number, if you write to us on WhatsApp and it is shared with us</li>
        <li>when messages were sent, delivered and read</li>
    </ul>
    <p>Our staff may also add a short note to a conversation. We do not collect your passwords or payment details.</p>

    <h2>How we use it</h2>
    <p>We use this information only to read, answer and keep a record of our conversation with you. We do not sell it or use it for advertising.</p>

    <h2>Who can see it</h2>
    <p>Only our staff with a login can see conversations. Data is stored on our hosting provider’s server. Our replies are delivered by Meta, whose own privacy policy also applies. We may disclose information where the law requires it.</p>

    @if ($aiProvider)
        <h2>AI assistant</h2>
        <p>An AI assistant may write replies to you. To do so, the recent text of our conversation and the voice messages you send are passed to {{ $aiProvider === App\Enums\AiProvider::Gemini ? 'Google (Gemini)' : 'OpenAI (GPT)' }}. Your name, phone number and photos are not sent, unless you mention such details in a message. You can ask for a person at any time.</p>
    @endif

    <h2>How long we keep it</h2>
    <p>We keep conversations until we no longer need them or you ask us to delete them.</p>

    <h2>Your choices</h2>
    <p>You can ask to see, correct or delete your information. See <a href="{{ route('data-deletion') }}">how to delete your data</a>.</p>

    <h2>Contact</h2>
    <p>{{ $owner }}@if ($email), <a href="mailto:{{ $email }}">{{ $email }}</a>@else. Message us on the same Facebook Page, Instagram account or WhatsApp number you used before.@endif</p>

    <section lang="bn" class="space-y-4 border-t border-line pt-6">
        <h2>সংক্ষেপে বাংলায়</h2>
        <p>আপনি আমাদের মেসেজ দিলে আপনার নাম, মেসেজ, ছবি বা ভয়েস, আর WhatsApp হলে ফোন নম্বর আমাদের কাছে জমা থাকে। শুধু উত্তর দেওয়ার কাজে এগুলো ব্যবহার করি। বিক্রি করি না, বিজ্ঞাপনেও ব্যবহার করি না। চাইলে যেকোনো সময় <a href="{{ route('data-deletion') }}">সব মুছে ফেলতে</a> বলতে পারেন।</p>
    </section>
</x-legal>
