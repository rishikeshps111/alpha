 @php
$site= \App\Models\SiteSetting::first();
 @endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Panel</title>
    
    <link rel="icon" type="image/png" href="{{ asset($site->favicon) }}">
    <link rel="shortcut icon" href="{{ asset($site->favicon) }}" type="image/x-icon">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
  <link href="{{asset('assets/vendor/bootstrap/css/bootstrap.min.css')}}" rel="stylesheet">
  <link href="{{asset('assets/vendor/bootstrap-icons/bootstrap-icons.css')}}" rel="stylesheet">
  <link href="{{asset('assets/vendor/boxicons/css/boxicons.min.css')}}" rel="stylesheet">
  <link href="{{asset('assets/vendor/quill/quill.snow.css')}}" rel="stylesheet">
  <link href="{{asset('assets/vendor/quill/quill.bubble.css')}}" rel="stylesheet">
  <link rel="stylesheet" href="{{asset('assets/fontawesome/css/fontawesome.css')}}">
  <link rel="stylesheet" href="{{asset('assets/fontawesome/css/brands.css')}}">
  <link rel="stylesheet" href="{{asset('assets/fontawesome/css/solid.css')}}">    
  <link href="{{asset('assets/vendor/remixicon/remixicon.css')}}" rel="stylesheet">
  <link href="{{asset('assets/vendor/simple-datatables/style.css')}}" rel="stylesheet">
  
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

  
  <link href="{{asset('assets/css/style.css')}}?v=20261029-sidebar-scroll" rel="stylesheet">
  <link href="{{asset('assets/css/custom.css')}}" rel="stylesheet">
  <link href="{{asset('css/admin.css')}}" rel="stylesheet">
  
  <style>
.org-chart-modern{
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 15px;
}

/* Base node style */
.node{
    min-width: 180px;
    padding: 10px 12px;
    border-radius: 10px;
    text-align: center;
    font-size: 13px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    background: #fff;
    border: 1px solid #eee;
}

/* Main team */
.node.main{
    background: linear-gradient(135deg,#6a11cb,#2575fc);
    color: #fff;
    font-weight: bold;
    font-size: 14px;
}

/* Owner */
.node.owner{
    border-left: 4px solid #28a745;
}

/* Director */
.node.director{
    border-left: 4px solid #ff9800;
}

/* Members */
.members{
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
}

.node.member{
    min-width: 150px;
    font-size: 12px;
}

/* Labels */
.label{
    font-size: 11px;
    font-weight: bold;
    color: #666;
}

.name{
    font-weight: 600;
    margin-top: 3px;
}

.phone{
    font-size: 11px;
    color: #777;
}

/* Connector line */
.connector{
    width: 2px;
    height: 12px;
    background: #ccc;
}
  </style>

 
@yield('head_extra')
</head>
