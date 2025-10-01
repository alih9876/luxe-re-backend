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
                                        <td align="left" style="padding: 20px 50px;">
                                            <p><strong>Hello,</strong></p>
                                            <p>There is a new <strong>job application</strong> from your site:</p>

                                            <p>
                                                <img src="{{ site_url }}/vendor/core/images/emails/person.png"
                                                     alt="Name" width="20" style="margin-right: 10px;" />
                                                <strong>Candidate:</strong> {{ candidate_name }}
                                            </p>

                                            <p>
                                                <img src="{{ site_url }}/vendor/core/images/emails/email.png"
                                                     alt="Email" width="20" style="margin-right: 10px;" />
                                                <strong>Email:</strong> 
                                                {{ candidate_email }}
                                            </p>

                                            <p>
                                                <img src="{{ site_url }}/vendor/core/images/emails/phone.png"
                                                     alt="Phone" width="20" style="margin-right: 10px;" />
                                                <strong>Phone:</strong> {{ candidate_phone }}
                                            </p>

                                            <p>
                                                <img src="{{ site_url }}/vendor/core/images/emails/briefcase.png"
                                                     alt="Job Position" width="20" style="margin-right: 10px;" />
                                                <strong>Position Applied:</strong> {{ job_name }}
                                            </p>

                                            <!-- Cover Letter -->
                                            <p>
                                                <img src="{{ site_url }}/vendor/core/images/emails/message.png"
                                                     alt="Cover Letter" width="20" style="margin-right: 10px;" />
                                                <strong>Cover Letter:</strong>
                                            </p>
                                            <div style="border-left: 4px solid #007bff; padding: 10px; margin: 10px 0; background-color: #f9f9f9; font-style: italic;">
                                                {{ candidate_cover }}
                                            </div>

                                            <!-- CV Download Link -->
                                            <p>
                                                <img src="{{ site_url }}/vendor/core/images/emails/file.png"
                                                     alt="CV" width="20" style="margin-right: 10px;" />
                                                <strong>Resume (CV):</strong>
                                                <br><br>
                                                <a href="{{ candidate_cv }}" target="_blank" style="color: #007bff; text-decoration: none; font-weight: bold;">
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
                                        <td align="center" style="padding: 30px 20px;">
                                            <p style="font-size: 16px;">You can reply to the applicant directly:</p> <br />
                                            <a href="mailto:{{ candidate_email }}" class="action-button" 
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