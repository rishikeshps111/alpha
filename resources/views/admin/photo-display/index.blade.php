@extends('admin.layouts.app')

@section('title', $headingLabel)

@section('content')
<div class="pagetitle">
	<h1>{{ $headingLabel }}</h1>
	<nav>
		<ol class="breadcrumb">
			<li class="breadcrumb-item"><a href="{{route('admin.dashboard')}}">Home</a></li>
			<li class="breadcrumb-item active">{{ $headingLabel }}</li>
		</ol>
	</nav>
</div>

<section class="section dashboard section-top-padding">
	<div class="row">
		<div class="col-lg-12 mb-3">
			<div class="main-table-container">
				<div class="row">
					<div class="col-lg-6">
						<form method="GET" class="w-100">
							<div class="table-search">
								<label for="displaySearch">{{ $headingLabel }}</label>
								<input type="text" id="displaySearch" class="form-control shadow-none" name="search" value="{{ request('search') }}">
							</div>
						</form>
					</div>
					<div class="col-lg-4 ms-auto">
						<div class="top-flex-btns">
							<a href="{{ route('admin.' . $routePrefix . '.create') }}" class="add-btn">Add {{ $headingLabel }}</a>
						</div>
					</div>
				</div>

				<div class="row mt-3">
					<div class="col-lg-12">
						<div class="table-container">
							<div class="row justify-content-between">
								<div class="col-lg-4">
									<div class="entry-select">
										<p>Showing</p>
										<form method="GET" action="{{ route('admin.' . $routePrefix . '.index') }}">
											<input type="hidden" name="search" value="{{ request('search') }}">
											<select name="entries" class="form-select shadow-none" onchange="this.form.submit()">
												<option value="10" {{ request('entries') == '10' ? 'selected' : '' }}>10</option>
												<option value="20" {{ request('entries') == '20' ? 'selected' : '' }}>20</option>
												<option value="50" {{ request('entries') == '50' ? 'selected' : '' }}>50</option>
											</select>
										</form>
										<p>Entries</p>
									</div>
								</div>
							</div>

							<div class="table-over">
								<table class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th">
									<thead>
										<tr>
											<th class="text-center">SL NO</th>
											<th class="text-center">Title</th>
											<th class="text-center">Image</th>
											<th class="text-center">Status</th>
											<th class="text-center">Action</th>
										</tr>
									</thead>
									<tbody>
										@forelse($photoDisplays as $item)
											<tr>
												<td>{{ $photoDisplays->firstItem() + $loop->index }}</td>
												<td>{{ $item->title }}</td>
												<td>
													@if($item->image)
														<img src="{{ asset($item->image) }}" alt="{{ $item->title }}" style="width: 80px; height: 60px; object-fit: cover; border-radius: 8px;">
													@else
														-
													@endif
												</td>
												<td>{{ $item->status }}</td>
												<td>
													<div class="action-btns">
														<a href="{{ route('admin.' . $routePrefix . '.edit', $item->id) }}" class="btn-edit"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>

														<form action="{{ route('admin.' . $routePrefix . '.destroy', $item->id) }}" method="POST">
															@csrf
															@method('DELETE')
															<button type="submit" class="btn-delete" onclick="return confirm('Delete this photo display?')"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
														</form>
													</div>
												</td>
											</tr>
										@empty
											<tr>
												<td colspan="5">No Records Found</td>
											</tr>
										@endforelse
									</tbody>
								</table>
							</div>
							<div class="table_bottom">
								<p>Showing {{ $photoDisplays->firstItem() ?? 0 }} to {{ $photoDisplays->lastItem() ?? 0 }} of {{ $photoDisplays->total() }} entries</p>
								<div class="table-pagination">
									{{ $photoDisplays->appends(request()->query())->links() }}
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>
@endsection
