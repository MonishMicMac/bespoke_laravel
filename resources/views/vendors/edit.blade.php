@include('layout.header')

<div class="container mt-4">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit Vendor List</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Activity</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Vendor List</a></li>
        </ul>
    </nav>

    {{-- ✅ Display Error Messages --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('vendor.update', $vendor->id) }}">
                @csrf
                <div class="form-group">
                    <label for="username">Vendor Name</label>
                    <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username', $vendor->username) }}" required>
                    @error('username')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $vendor->email) }}" required>
                    @error('email')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="mobile_no">Mobile</label>
                    <input type="text" class="form-control @error('mobile_no') is-invalid @enderror" id="mobile_no" name="mobile_no" value="{{ old('mobile_no', $vendor->mobile_no) }}" required>
                    @error('mobile_no')
                        <span class="text-danger">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary mt-3">Update Vendor</button>
            </form>
        </div>
    </div>

</div>

@include('layout.footer')
