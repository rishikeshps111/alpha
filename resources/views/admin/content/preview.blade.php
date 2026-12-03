@extends('admin.layouts.app')
@section('content')

<section class="section dashboard section-top-padding">

    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="main-table-container">
                <div class="container mt-4">
                
                    <h4>{{ $content->title }}</h4>
                
                    @if($content->type == 'video')
                
                        {{-- Uploaded video --}}
                        @if($content->video_file)
                            <video width="100%" controls>
                                <source src="{{ asset($content->video_file) }}" type="video/mp4">
                            </video>
                        @endif
                
                        {{-- Video URL --}}
                        @if($content->video_url)
                            @php
                                $embedUrl = str_replace("watch?v=", "embed/", $content->video_url);
                            @endphp
                            <iframe width="100%" height="500" src="{{ $embedUrl }}" frameborder="0" allowfullscreen></iframe>
                        @endif
                
                    @elseif($content->type == 'document')
                
                        @if($content->file)
                            <iframe src="{{ asset($content->file) }}" width="100%" height="600px"></iframe>
                        @endif
                
                    @elseif($content->type == 'link')
                
                        <a href="{{ $content->link }}" target="_blank" class="btn btn-primary">
                            Open Link
                        </a>
                
                    @endif
                
                </div>
            </div>
        </div>
    </div>
    </section>
        

@endsection
