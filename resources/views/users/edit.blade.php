@include('layout.header')

<div class="container mt-4">

    <h1 style="margin-top: 10px; font-size: 24px;">Edit Users List</h1>

    <nav aria-label="breadcrumb" style="margin-bottom: 15px;">
        <ul style="list-style: none; display: flex; gap: 8px; padding: 0; margin: 0;">
            <li style="display: inline;"><a href="#">Activity</a></li>
            <li style="display: inline;">&gt;</li>
            <li style="display: inline;"><a href="#">Users List</a></li>
        </ul>
    </nav>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('user.update', $user->id) }}">
                @csrf
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" value="{{ $user->username }}" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ $user->email }}" required>
                </div>
                <div class="form-group">
                    <label for="mobile">Mobile</label>
                    <input type="text" class="form-control" id="mobile_no" name="mobile" value="{{ $user->mobile }}"
                        required>
                </div>
                <button type="submit" class="btn btn-primary mt-3">Update</button>
            </form>
        </div>
    </div>

</div>

@include('layout.footer')