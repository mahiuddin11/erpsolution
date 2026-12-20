{{-- File: resources/views/backend/layouts/partials/alertmessage.blade.php --}}
{{-- Replace your current alertmessage.blade.php with this one. --}}
{{-- NO new partial file is needed — this uses your existing SweetAlert setup. --}}
{{--
    CHANGE: session flash messages (success / error / info / warning) now show
    as a SweetAlert POPUP (center modal with OK button) instead of a Toast
    (small notification at top-right that disappears after 3 seconds).

    How it works:
    - Your existing alertMessage.error() / .confirm() / .formalConfirm()
      helpers are kept exactly as they are.
    - A new alertMessage.success() helper is added (same style as error).
    - The flash-message block at the bottom reads the session and shows the
      popup with the matching helper.
    - This partial is included TWICE in the master layout, so the
      window.__flashAlertShown flag makes sure the popup shows only ONCE.
    - Swal is loaded in scripts.blade.php (after this partial), so the popup
      waits for DOMContentLoaded when Swal is not ready yet.

    No controller change is needed — controllers still use
    session()->flash('success' | 'error', '...') as before.
    This applies to EVERY page (master layout includes this partial).
--}}
<script>
    function alertMessage() {
        function error(message) {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: message
            })
        }

        function success(message) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: message
            })
        }

        function confirm(message, deleteitem) {

            Swal.fire({
                title: 'Are you sure?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteitem();
                    Swal.fire(
                        'Deleted!',
                        'Your file has been deleted.',
                        'success'
                    )

                }
            })
        }


        function formalConfirm(message, deleteitem) {

            Swal.fire({
                title: 'Are you sure?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes!'
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteitem();
                    Swal.fire(
                        'Update!',
                        'Status Update SuccessFully.',
                        'success'
                    )

                }
            })
        }

        alertMessage.error = error;
        alertMessage.success = success;
        alertMessage.confirm = confirm;
        alertMessage.formalConfirm = formalConfirm;
    }

    alertMessage();
</script>

{{-- Session flash messages as SweetAlert popups (uses the helpers above). --}}
{{-- Only the first message shows (one popup at a time). --}}
@if (Session::has('success') ||
        Session::has('error') ||
        Session::has('info') ||
        Session::has('warning') ||
        $errors->any())
    <script>
        (function() {
            // This partial is included twice in the master layout — show once only.
            if (window.__flashAlertShown) return;
            window.__flashAlertShown = true;

            function showFlash() {
                @if (Session::has('success'))
                    alertMessage.success({!! json_encode(Session::get('success')) !!});
                @elseif (Session::has('error'))
                    alertMessage.error({!! json_encode(Session::get('error')) !!});
                @elseif (Session::has('info'))
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        text: {!! json_encode(Session::get('info')) !!}
                    });
                @elseif (Session::has('warning'))
                    Swal.fire({
                        icon: 'warning',
                        title: 'Warning!',
                        text: {!! json_encode(Session::get('warning')) !!}
                    });
                @elseif ($errors->any())
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        html: {!! json_encode(implode('<br>', $errors->all())) !!}
                    });
                @endif
            }

            // Swal loads in scripts.blade.php (after this partial) — wait if needed.
            if (typeof Swal !== 'undefined') {
                showFlash();
            } else {
                document.addEventListener('DOMContentLoaded', showFlash);
            }
        })();
    </script>
@endif
