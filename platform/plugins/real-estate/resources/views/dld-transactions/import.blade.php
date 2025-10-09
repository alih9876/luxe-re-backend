@extends('core/base::layouts.master')

@section('content')
    <div class="max-width-1200">
        <div class="note note-info mb-3">
            <p>Upload a CSV file to import DLD transactions.</p>
        </div>

        <form action="{{ route('dld_transaction.import.post') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-group mb-3">
                <label for="csv_file">Choose CSV File</label>
                <input type="file" name="csv_file" id="csv_file" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fa fa-upload"></i> Import
            </button>
            <a href="{{ route('dld_transaction.index') }}" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
@endsection