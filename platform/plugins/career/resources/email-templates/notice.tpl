{{ header }}

<table width="100%">
    <tbody>
        <!-- Header Section -->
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
                                            <p>There is a new <strong>job application</strong> from your site:</p>

                                            <p>
                                                <strong>👤 Candidate Name:</strong> {{ candidate_name }}
                                            </p>

                                            <p>
                                                <strong>✉️ Email Address:</strong> {{ candidate_email }}
                                            </p>

                                            <p>
                                                <strong>📞 Phone Number:</strong> {{ candidate_phone }}
                                            </p>

                                            <p>
                                                <strong>💼 Position Applied:</strong> {{ job_name }}
                                            </p>

                                        

                                           <!-- Resume (CV) -->
                                            <p>
                                                <strong>📎 Resume (CV):</strong>
                                            </p>
                                            <p>
                                                <a href="{{ candidate_cv }}" target="_blank" 
                                                   style="color: #007bff; text-decoration: underline; font-weight: normal;">
                                                    🔽 Download Candidate's CV
                                                </a>
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Action Button Section -->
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
                                                You can reply to the applicant directly:
                                            </p> <br />
                                            <a href="mailto:{{ candidate_email }}" 
                                               style="background-color: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 4px; font-weight: bold; display: inline-block;">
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