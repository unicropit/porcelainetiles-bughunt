{{-- Inline lead form inside a post (requirements 21.4): top, middle or bottom, chosen per post. --}}
<aside class="post-form post-form--{{ $pos }}" aria-label="Ask our team">
    <div class="post-form__copy">
        <p class="post-form__title">{{ $pos === 'bottom' ? 'Want factory prices for your project?' : 'Have a question about this?' }}</p>
        <p class="post-form__text">Leave your mobile number or email — our tile team will reply with prices, sizes and availability.</p>
    </div>
    <form method="post" action="{{ route('lead.enquiry') }}" class="post-form__form" data-ajax-form="blog-{{ $pos }}" data-lead-form="blog" novalidate>
        @csrf
        <x-form-guard />
        <input type="hidden" name="type" value="contact">
        <input type="hidden" name="message" value="Question from the blog article “{{ \Illuminate\Support\Str::limit($post->title, 150) }}”.">
        <input type="hidden" name="page_url" value="{{ $post->url() }}">
        <x-contact-field :id="'post-contact-'.$pos" label="Mobile number or email" :hide-label="true" />
        <button class="btn btn--primary" type="submit">Get a reply</button>
        <p class="form-done" data-form-done hidden role="status"></p>
    </form>
</aside>
