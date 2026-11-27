<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\PersonalData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Personal data requests (PDPA 2022): Super admin only (B18, DEC-120).
 * Searches are sent by POST so the email or phone never appears in addresses or server logs.
 * The activity log records that a request was handled and how much was affected, not who it was.
 */
class PersonalDataController extends Controller
{
    public function index(): View
    {
        return view('admin.personal-data', ['query' => null, 'found' => null]);
    }

    public function search(Request $request): View
    {
        $q = $this->query($request);

        return view('admin.personal-data', ['query' => $q, 'found' => PersonalData::find($q)]);
    }

    public function export(Request $request): StreamedResponse
    {
        $q = $this->query($request);
        $data = PersonalData::export($q);
        ActivityLog::record($request->user(), 'personal_data.exported', null, ['enquiries' => count($data['enquiries']), 'client_accounts' => count($data['client_accounts'])]);

        return response()->streamDownload(
            fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            'personal-data-'.now()->format('Y-m-d').'.json',
            ['Content-Type' => 'application/json; charset=UTF-8', 'Cache-Control' => 'no-store'],
        );
    }

    public function erase(Request $request): RedirectResponse
    {
        $q = $this->query($request);
        $request->validate(['confirm' => ['required', 'in:DELETE']], ['confirm.in' => 'Type DELETE in capitals to confirm.', 'confirm.required' => 'Type DELETE in capitals to confirm.']);
        $counts = PersonalData::erase($q);
        ActivityLog::record($request->user(), 'personal_data.erased', null, $counts);

        return redirect()->route('admin.personal-data.index')->with('status', sprintf(
            'Done. Removed %d client account(s), anonymised %d enquiry(ies), deleted %d newsletter entry(ies) and %d agent application(s).',
            $counts['client_accounts'], $counts['enquiries'], $counts['newsletter'], $counts['agent_applications'],
        ));
    }

    private function query(Request $request): string
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:190']], ['q.required' => 'Enter an email address or phone number.']);
        $parsed = PersonalData::parse($data['q']);
        if (! $parsed['email'] && ! $parsed['phone']) {
            throw ValidationException::withMessages(['q' => 'Enter a full email address, or a phone number with at least 9 digits.']);
        }

        return $parsed['query'];
    }
}
