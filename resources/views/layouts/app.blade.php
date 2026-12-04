<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.6/css/dataTables.dataTables.css" />
    <link rel="stylesheet" href="{{ asset('admin/css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css" />
    <style>
        /* Styling tambahan agar dropzone menyatu dengan desain Xero Anda */
        #buktiDropzone {
            border: 2px dashed #1ab394;
            border-radius: 5px;
            background: #f4fdf9;
            min-height: 120px;
            padding: 10px;
            cursor: pointer;
        }
        #buktiDropzone .dz-message {
            color: #1ab394;
            font-weight: 600;
            font-size: 14px;
            margin: 2em 0;
        }
    </style>
</head>
<body>

    <div class="d-flex" id="wrapper">
        @include('layouts.navbar')

        <div id="page-content-wrapper" class="w-100">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <span class="navbar-brand mb-0 h1">Admin Panel</span>
            </nav>

            <div class="container-fluid mt-4">
                @yield('content')
            </div>
        </div>
    </div>

    <!-- Modal Login -->
    <div class="modal fade" id="loginModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Login Admin</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <form id="loginForm">
                        @csrf

                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            Login
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>


    @include('layouts.footer')

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.js"></script>
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.6/js/dataTables.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
   <script src="{{ asset('assets/js/main.js') }}?v={{ filemtime(public_path('assets/js/main.js')) }}"></script>
    <script>
        $("#loginForm").on("submit", function(e){
                e.preventDefault();
                const param_send = {
                    email: $('input[name="email"]').val(),
                    password: $('input[name="password"]').val()
                };
                //console.log('login--',$(this).serialize())
            ajaxRequest( `{{ route('login') }}`,'POST',param_send, null)
                .then(response =>{
                    //console.log('sss',response)
                    if(response.status == 200){
                        //console.log(response.access_token)
                        localStorage.setItem('token', response.data.access_token);
                        localStorage.setItem('user_menu', JSON.stringify(response.data.menu));
                        Swal.fire({
                            title: "Login sukses",
                            text: "Berhasil Login",
                            icon: "success"
                        });
                        window.location.reload();
                    }else{
                        const msg = (response && response.data && response.data.message) ? response.data.message : (response.statusText || 'Terjadi kesalahan.');
                        Swal.fire('Gagal!', msg, 'error');
                    }
                    $("#loginModal").modal("hide")
                })
                .catch((err)=>{
                    const msg = (err && err.error && err.error.message) ? err.error.message : (err && err.message ? err.message : 'Email atau Password salah.');
                    Swal.fire('Gagal!', msg, 'error');
                    //console.log('error select2 invoice',err);
                    $("#loginModal").modal("hide")
                })
        })

        $("#logout_btn").on("click", function(e){
            $.ajax({
                url: `{{ route('logout') }}`,
                type: 'post',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    'Accept': 'application/json'
                },
                success: function (response) {
                    //console.log(response);
                    if(response.status == "success"){
                        localStorage.removeItem("token");
                        localStorage.removeItem("user_menu");
                        Swal.fire({
                            title: "Logout sukses",
                            text: "Berhasil logout",
                            icon: "success"
                        });
                    }
                },
                error: function (xhr) {
                    console.error(xhr.responseText);
                }
            });
                        //    ajaxRequest( `{{ route('login') }}`,'POST',localStorage.getItem('token'), null)
            //     .then(response =>{
                    // if(response.status == 200){

                    //     Swal.fire({
                    //         title: "Login sukses",
                    //         text: "Berhasil Login",
                    //         icon: "success"
                    //     });
                    // }
            //     })
            //     .catch((err)=>{
            //         Swal.fire('Gagal!', err.message || 'Terjadi kesalahan.', 'error');
            //     })
        })
    </script>

    @stack('scripts')
</body>
</html>
