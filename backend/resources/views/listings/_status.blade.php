<span class="badge badge-{{ $listing->publication }}">{{ $listing->publicationLabel() }}</span>
<span class="badge badge-av-{{ $listing->availability }}">{{ $listing->availabilityLabel() }}</span>
@if ($listing->featured)<span class="badge badge-featured">Featured</span>@endif
