@include('layout.header')

<div class="container">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit Commission</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Master</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Commission</a></li>
        </ul>
    </nav>

    <!-- Display validation errors -->

    <!-- Display error message if any -->
    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <!-- Display validation errors -->
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <!-- Edit Commission Form -->
    <div class="card">
        <div class="card-body">
            <form action="{{ route('commission.update', $commission->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="edit_commission" class="form-label">Commission Percentage</label>
                    <input type="number" name="edit_commission" id="edit_commission" class="form-control"
                        value="{{ old('edit_commission', $commission->commission_percentage) }}" required>
                </div>

                <button type="submit" class="btn btn-primary">Update Commission</button>
                <a href="{{ route('commission.index') }}" class="btn btn-primary">Cancel</a>
            </form>
        </div>
    </div>

</div>


@include('layout.footer')
