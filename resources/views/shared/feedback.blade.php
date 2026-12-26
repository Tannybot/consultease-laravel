@foreach($reviews as $review)
    <div class="queue-row">
        <strong>{{ ucfirst($review->author) }} feedback · {{ $review->rating }}/5</strong>
        @if($review->comments)<p class="prose">{{ \Illuminate\Support\Facades\Crypt::decryptString($review->comments) }}</p>@endif
    </div>
@endforeach
@if(!$reviews->contains('author', $role))
    <details><summary>Give feedback</summary>
        <form class="flow" action="{{ route($role.'.submit-review') }}" method="post">@csrf
            <input type="hidden" name="appoid" value="{{ $item->appoid }}">
            <label>Rating<select required name="rating">
                <option value="">Select a rating</option>
                @foreach(range(5,1) as $rating)<option value="{{ $rating }}">{{ $rating }} out of 5</option>@endforeach
            </select></label>
            <label>Comments shared with the other participant (optional)<textarea name="comments" maxlength="1000"></textarea></label>
            <button class="ce-button">Submit feedback</button>
        </form>
    </details>
@endif
