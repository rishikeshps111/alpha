<form method="GET" class="row g-3 mb-4">
    @if(isset($registrations))
    <div class="col-md-4">
        <label for="recruitment-search" class="form-label">Name or mobile</label>
        <input id="recruitment-search" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" maxlength="255">
    </div>
    @endif
    <div class="col-md-3">
        <label for="recruitment-from" class="form-label">From date (IST)</label>
        <input id="recruitment-from" type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
    </div>
    <div class="col-md-3">
        <label for="recruitment-to" class="form-label">To date (IST)</label>
        <input id="recruitment-to" type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
    </div>
    <div class="col-md-2 d-flex gap-2 align-items-end">
        <button class="btn btn-primary" type="submit">Filter</button>
        <a class="btn btn-outline-secondary" href="{{ url()->current() }}">Reset</a>
    </div>
</form>
