<x-legal title="Delete Your Data">
    <p>You can ask {{ $owner }} to delete everything stored about you in {{ config('app.name') }}.</p>

    <h2>How to ask</h2>
    <ol>
        @if ($email)
            <li>Email <a href="mailto:{{ $email }}?subject=Delete%20my%20data">{{ $email }}</a> with the subject “Delete my data”.</li>
            <li>Tell us which service you used (Messenger, Instagram or WhatsApp) and your name, username or phone number there.</li>
        @else
            <li>Send us the message “Delete my data” on the same Facebook Page, Instagram account or WhatsApp number you used before.</li>
        @endif
        <li>We may ask you to confirm from that account, so that nobody else can delete your data.</li>
    </ol>

    <h2>What we delete</h2>
    <p>We permanently delete your messages, attachments, name, username, profile picture, phone number and our notes from the inbox. Copies held by Facebook, Instagram or WhatsApp stay in your own account, and you can delete them there.</p>
    <p>If you message us again later, a new conversation is created.</p>

    <section lang="bn" class="space-y-4 border-t border-line pt-6">
        <h2>বাংলায়</h2>
        <p>@if ($email)<a href="mailto:{{ $email }}">{{ $email }}</a> ঠিকানায় “Delete my data” লিখে ইমেইল করুন। কোন অ্যাপ থেকে মেসেজ দিয়েছিলেন আর সেখানে আপনার নাম বা নম্বর কী, সেটা জানান।@else আগে যেখানে মেসেজ দিয়েছিলেন, সেখানেই “Delete my data” লিখে পাঠান।@endif যাচাই করে আপনার সব মেসেজ, ছবি ও তথ্য স্থায়ীভাবে মুছে দেব।</p>
    </section>
</x-legal>
