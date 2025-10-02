{{ header }}

<table width="100%">
    <tbody>
        <!-- Message Section -->
        <tr>
            <td class="wrapper" width="700" align="center">
                <table class="section" cellpadding="0" cellspacing="0" width="700" bgcolor="#f8f8f8">
                    <tr>
                        <td class="column" align="left">
                            <table>
                                <tbody>
                                    <tr>
                                        <td align="left" style="padding: 20px 50px; font-family: Arial, sans-serif; font-size: 14px; color: #333;">
                                            <p><strong>Hello,</strong></p>
                                            <p>You have received a new message from your website contact form:</p>

                                            <p>
                                                <strong>👤 Name:</strong> {{ contact_name }}
                                            </p>

                                            <p>
                                                <strong>📧 Email:</strong> {{ contact_email }}
                                            </p>

                                            <p>
                                                <strong>📞 Phone:</strong> {{ contact_phone }}
                                            </p>

                                            <p>
                                                <strong>📍 Address:</strong> {{ contact_address }}
                                            </p>

                                            <p>
                                                <strong>📌 Subject:</strong> {{ contact_subject }}
                                            </p>

                                            <p>
                                                <strong>💬 Message:</strong>
                                            </p>
                                            <div style="border-left: 4px solid #007bff; padding: 10px 15px; margin: 10px 0; background-color: #f9f9f9; font-style: italic; line-height: 1.6;">
                                                {{ contact_content }}
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Reply Button Section -->
        <tr>
            <td class="wrapper" width="700" align="center">
                <table class="section main" cellpadding="0" cellspacing="0" width="700">
                    <tr>
                        <td class="column" align="center">
                            <table>
                                <tbody>
                                    <tr>
                                        <td align="center" style="padding: 30px 20px; font-family: Arial, sans-serif;">
                                            <p style="font-size: 16px; color: #333;">
                                                You can reply directly to <strong>{{ contact_email }}</strong>:
                                            </p> <br />
                                            <a href="mailto:{{ contact_email }}" 
                                               style="background-color: #28a745; color: white; padding: 12px 30px; text-decoration: none; border-radius: 4px; font-weight: bold; display: inline-block;">
                                                Reply via Email
                                            </a>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </tbody>
</table>

{{ footer }}