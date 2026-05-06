<p>New contact request received.</p>
<p><strong>Name:</strong> {{ $submission->name }}</p>
<p><strong>Email:</strong> {{ $submission->email }}</p>
@if ($submission->company)
    <p><strong>Company:</strong> {{ $submission->company }}</p>
@endif
<p><strong>Subject:</strong> {{ $submission->subject }}</p>
<p><strong>Message:</strong></p>
<p>{{ $submission->message }}</p>
