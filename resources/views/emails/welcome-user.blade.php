<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to ProcureFlow</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f9fafb; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #111827;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellspacing="0" cellpadding="0" border="0" style="max-width: 560px; width: 100%; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden;">
                    <!-- ProcureFlow Brand Header -->
                    <tr>
                        <td style="padding: 22px 32px; background-color: #f8fafc; border-bottom: 1px solid #e5e7eb;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="vertical-align: middle; padding-right: 10px;">
                                        <div style="width: 34px; height: 34px; line-height: 34px; text-align: center; background-color: #3730A3; border-radius: 9px; color: #ffffff; font-weight: 800; font-size: 14px; letter-spacing: -0.5px;">
                                            <span style="color: #10B981;">&#9679;</span>PF
                                        </div>
                                    </td>
                                    <td style="vertical-align: middle;">
                                        <span style="font-size: 20px; font-weight: 700; letter-spacing: -0.02em; color: #312e81;">
                                            ProcureFl<span style="color: #059669;">o</span>w
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Email Body -->
                    <tr>
                        <td style="padding: 32px;">
                            <h1 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 700; color: #111827;">
                                Welcome to ProcureFlow
                            </h1>

                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #374151;">
                                Hi <strong>{{ $user->name }}</strong>,
                            </p>

                            <p style="margin: 0 0 20px 0; font-size: 15px; line-height: 1.6; color: #374151;">
                                An administrator has created your ProcureFlow account{{ $companyName ? ' for ' . $companyName : '' }}
                                with the role of <strong style="text-transform: capitalize; color: #111827;">{{ str_replace('_', ' ', $user->role) }}</strong>.
                            </p>

                            <!-- Credentials Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 8px; margin: 20px 0;">
                                <tr>
                                    <td style="padding: 18px 20px;">
                                        <p style="margin: 0 0 10px 0; font-size: 14px; color: #111827;">
                                            <strong>Login URL:</strong>
                                            <a href="{{ rtrim(config('app.url'), '/') }}/login" style="color: #3730A3; text-decoration: none;">
                                                {{ rtrim(config('app.url'), '/') }}/login
                                            </a>
                                        </p>
                                        <p style="margin: 0 0 10px 0; font-size: 14px; color: #111827;">
                                            <strong>Email:</strong> {{ $user->email }}
                                        </p>
                                        <p style="margin: 0; font-size: 14px; color: #111827;">
                                            <strong>Temporary Password:</strong>
                                            <code style="background-color: #e5e7eb; color: #111827; padding: 3px 8px; border-radius: 4px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 14px;">{{ $temporaryPassword }}</code>
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 24px 0;">
                                <tr>
                                    <td style="border-radius: 6px; background-color: #3730A3;">
                                        <a href="{{ rtrim(config('app.url'), '/') }}/login" style="display: inline-block; padding: 12px 22px; font-size: 14px; font-weight: 600; color: #ffffff; text-decoration: none;">
                                            Log In to ProcureFlow
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.5; color: #4b5563;">
                                For security, please log in and update your password from your <strong>Profile</strong> page right away.
                            </p>

                            <p style="margin: 0; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 13px; color: #6b7280;">
                                — The ProcureFlow Team
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
