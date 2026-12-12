@extends('follow-up.hr.layout')
@section('title', 'Check Now')
@section('content')
<div class="col-lg-12 mb-3"><div class="main-table-container"><div class="table-container"><div class="table-over">
    <table class="align-middle mb-0 table tble-cstm table-img-logo nowrap-th"><thead><tr>
        <th class="text-center">Name</th><th class="text-center">Day</th><th class="text-center">Gap</th><th class="text-center">Mark</th><th class="text-center">Call</th>
    </tr></thead><tbody class="field-table"><tr>
        <td><select class="form-select shadow-none"><option value="">Select Name</option><option value="1">Harani sree</option></select></td>
        <td><input type="text" class="form-control shadow-none" placeholder="Day"></td>
        <td><input type="text" class="form-control shadow-none" placeholder="Gap"></td>
        <td><input type="text" class="form-control shadow-none" placeholder="Mark"></td>
        <td><div class="action-btns d-flex justify-content-center gap-2"><a href="#!" class="btn-edit"><i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i></a><a href="#!" class="btn-edit"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i></a></div></td>
    </tr></tbody></table>
</div></div></div></div>
@endsection
