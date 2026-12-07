<?php

namespace App\Http\Controllers;

use App\Support\Installer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Runs without sessions or CSRF (APP_KEY may not exist yet). Ownership is
 * proven by the database details (fresh setup), or by INSTALL_TOKEN / the
 * database password when .env already exists.
 */
class InstallController extends Controller
{
    public function show(Request $request)
    {
        abort_if(Installer::isInstalled(), 404);

        if (! Installer::hasEnv()) {
            return $this->freshForm();
        }

        return $this->tokenForm();
    }

    public function store(Request $request)
    {
        abort_if(Installer::isInstalled(), 404);

        if (! Installer::hasEnv()) {
            return $this->storeFresh($request);
        }

        $validator = Validator::make($request->all(), [
            'proof' => 'required|string',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190',
        ], [], ['proof' => Installer::proofMode() === 'token' ? 'install token' : 'database password']);

        $errors = $validator->errors()->all();
        $old = $request->only('name', 'email');

        if ($request->filled('proof') && ! Installer::proofMatches($request->input('proof'))) {
            $errors[] = Installer::proofMode() === 'token'
                ? 'The install token does not match INSTALL_TOKEN in .env.'
                : 'That is not the database password saved in .env.';
        }

        if (! Installer::ready()) {
            $errors[] = 'Fix the items marked ✗ above first.';
        }

        if ($errors) {
            return $this->tokenForm($errors, $old, 422);
        }

        try {
            $link = Installer::ensureAccessLink($request->getSchemeAndHttpHost(), $request->input('email'));
            Installer::run([...$request->only('name', 'email'), 'password' => Str::random(40)], $request->boolean('wipe'));
        } catch (Throwable $e) {
            Log::error('Install failed', ['exception' => $e]);

            return $this->tokenForm(['Installation failed: '.$e->getMessage()], $old, 500);
        }

        return view('install.done', ['email' => $request->input('email'), 'linkLogin' => true, 'link' => $link]);
    }

    private function tokenForm(array $problems = [], array $old = [], int $status = 200)
    {
        return response()->view('install.index', [
            'checks' => Installer::checks(),
            'ready' => Installer::ready(),
            'proofMode' => Installer::proofMode(),
            'leftovers' => Installer::leftoverTables(),
            'problems' => $problems,
            'old' => $old,
        ], $status);
    }

    /**
     * Browser-only setup (no .env yet): database details + name/email in one form.
     */
    private function freshForm(array $problems = [], array $old = [], int $status = 200)
    {
        $checks = Installer::serverChecks();

        return response()->view('install.fresh', [
            'checks' => $checks,
            'ready' => collect($checks)->every('ok'),
            'account' => Installer::hostingAccount(),
            'problems' => $problems,
            'old' => $old,
        ], $status);
    }

    private function storeFresh(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'db_database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'db_username' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'db_password' => 'nullable|string|max:190',
            'db_host' => 'nullable|string|max:100',
            'wipe' => 'nullable|boolean',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190',
        ], [], [
            'db_database' => 'database name',
            'db_username' => 'database user',
            'db_password' => 'database password',
        ]);

        $old = $request->only('db_database', 'db_username', 'name', 'email', 'wipe');

        if ($validator->fails()) {
            return $this->freshForm($validator->errors()->all(), $old, 422);
        }

        if (! collect(Installer::serverChecks())->every('ok')) {
            return $this->freshForm(['Fix the items marked ✗ above first.'], $old, 422);
        }

        try {
            $link = Installer::runFresh(
                $validator->validated(),
                $request->only('name', 'email'),
                $request->getSchemeAndHttpHost(),
                $request->isSecure(),
            );
        } catch (Throwable $e) {
            Log::error('Browser install failed', ['exception' => $e]);
            // A half-written .env would switch the page to the token form; remove it so they can retry.
            if (! Installer::isInstalled()) {
                @unlink(Installer::envPath());
            }

            return $this->freshForm([$e->getMessage()], $old, 422);
        }

        return view('install.done', ['email' => $request->input('email'), 'linkLogin' => true, 'link' => $link]);
    }

}
