{{-- Shown when the CSRF token or the session expired before a form was submitted. --}}
<x-z.error-page code="419" icon="pi-clock" title="انتهت صلاحية الصفحة" message="لأسباب أمنية انتهت صلاحية هذه الصفحة. أعد تحميلها وحاول مرة أخرى." :retry="true" />
