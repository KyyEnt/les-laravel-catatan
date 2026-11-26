@extends('layouts.app')

@section('title', 'Detail Kontak')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">

        <div class="card shadow-sm">

            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Detail Kontak</strong>

                <small class="text-muted">
                    {{ $kontak->created_at->format('d F Y, H:i') }}
                </small>
            </div>

            <div class="card-body">

                <div class="mb-3">
                    <label class="form-label fw-bold">Nama</label>
                    <p class="form-control-plaintext">
                        {{ $kontak->nama }}
                    </p>
                </div>

                <hr>

                <div class="mb-3">
                    <label class="form-label fw-bold">Email</label>
                    <p class="form-control-plaintext">
                        {{ $kontak->email }}
                    </p>
                </div>

                <hr>

                <div class="mb-3">
                    <label class="form-label fw-bold">Pesan</label>
                    <div class="border rounded p-3">
                        {!! nl2br(e($kontak->pesan)) !!}
                    </div>
                </div>

            </div>

            <div class="card-footer text-end">
                <a href="/kontak" class="btn btn-secondary">
                    ← Kembali
                </a>
            </div>

        </div>

    </div>
</div>
@endsection