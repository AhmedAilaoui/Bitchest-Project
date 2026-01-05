// Email Service - Simulates sending emails
class EmailService {
  constructor() {
    this.sentEmails = JSON.parse(localStorage.getItem("sentEmails") || "[]");
  }

  // Generate random password
  generatePassword(length = 12) {
    const charset =
      "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
    let password = "";
    for (let i = 0; i < length; i++) {
      password += charset.charAt(Math.floor(Math.random() * charset.length));
    }
    // Ensure no whitespace
    return password.trim().replace(/\s/g, "");
  }

  // Send account creation email (simulated)
  sendAccountCreationEmail(email, password, firstName = "") {
    const emailRecord = {
      id: Date.now(),
      to: email,
      type: "account_creation",
      subject: "🎉 Bienvenue sur BitChest! Vos identifiants de connexion",
      timestamp: new Date().toISOString(),
      content: this.generateAccountCreationTemplate(email, password, firstName),
      status: "sent",
    };

    this.sentEmails.unshift(emailRecord);
    this.saveToLocalStorage();

    // Log to console for development
    console.log("📧 Email envoyé:", {
      to: email,
      subject: emailRecord.subject,
      password: password,
    });

    return emailRecord;
  }

  // Send approval notification email
  sendApprovalEmail(email, firstName = "") {
    const emailRecord = {
      id: Date.now(),
      to: email,
      type: "approval_notification",
      subject: "✅ Votre demande d'inscription a été approuvée!",
      timestamp: new Date().toISOString(),
      content: this.generateApprovalTemplate(email, firstName),
      status: "sent",
    };

    this.sentEmails.unshift(emailRecord);
    this.saveToLocalStorage();

    console.log("📧 Email d'approbation envoyé à:", email);

    return emailRecord;
  }

  // Send rejection email
  sendRejectionEmail(email, reason = "", firstName = "") {
    const emailRecord = {
      id: Date.now(),
      to: email,
      type: "rejection_notification",
      subject: "❌ Votre demande d'inscription a été rejetée",
      timestamp: new Date().toISOString(),
      content: this.generateRejectionTemplate(email, reason, firstName),
      status: "sent",
    };

    this.sentEmails.unshift(emailRecord);
    this.saveToLocalStorage();

    console.log("📧 Email de rejet envoyé à:", email);

    return emailRecord;
  }

  // Get all sent emails
  getAllSentEmails() {
    return this.sentEmails;
  }

  // Get emails sent to a specific address
  getEmailsForAddress(email) {
    return this.sentEmails.filter((e) => e.to === email);
  }

  // Get sent emails of a specific type
  getEmailsByType(type) {
    return this.sentEmails.filter((e) => e.type === type);
  }

  // Template generators
  generateAccountCreationTemplate(email, password, firstName = "") {
    const name = firstName || email.split("@")[0];
    return `
<html>
  <head>
    <style>
      body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
      .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa; border-radius: 8px; }
      .header { background: linear-gradient(135deg, #01ff19, #0066ff); color: white; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px; }
      .header h1 { margin: 0; font-size: 28px; }
      .content { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
      .credentials { background: #f0f0f0; padding: 15px; border-left: 4px solid #01ff19; margin: 20px 0; border-radius: 4px; }
      .credentials p { margin: 10px 0; font-size: 14px; }
      .credentials strong { color: #01ff19; font-weight: bold; }
      .button { display: inline-block; background: #01ff19; color: black; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: bold; margin: 20px 0; }
      .footer { text-align: center; color: #999; font-size: 12px; padding-top: 20px; border-top: 1px solid #eee; }
      .warning { background: #fff3cd; padding: 10px; border-left: 4px solid #ffc107; margin: 15px 0; border-radius: 4px; color: #856404; }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="header">
        <h1>🪙 BITCHEST</h1>
        <p>Bienvenue sur la plateforme de trading crypto!</p>
      </div>

      <div class="content">
        <h2>Bonjour ${name}! 👋</h2>
        <p>Votre demande d'inscription a été <strong style="color: #01ff19;">approuvée</strong>! 🎉</p>
        
        <p>Voici vos identifiants de connexion :</p>
        
        <div class="credentials">
          <p><strong>Email:</strong> ${email}</p>
          <p><strong>Mot de passe temporaire:</strong> <code style="background: white; padding: 5px 10px; border-radius: 4px; font-family: monospace;">${password}</code></p>
        </div>

        <div class="warning">
          <strong>⚠️ Important:</strong> Veuillez changer votre mot de passe dès votre première connexion pour des raisons de sécurité.
        </div>

        <p>Vous pouvez maintenant accéder à votre compte en utilisant ces identifiants.</p>

        <a href="http://localhost:8080/login" class="button">Se connecter à BitChest →</a>

        <p style="margin-top: 30px; color: #666; font-size: 14px;">
          Si vous avez des questions, n'hésitez pas à nous contacter à support@bitchest.com
        </p>
      </div>

      <div class="footer">
        <p>© 2025 BitChest. Tous droits réservés.</p>
      </div>
    </div>
  </body>
</html>
    `;
  }

  generateApprovalTemplate(email, firstName = "") {
    const name = firstName || email.split("@")[0];
    return `
<html>
  <head>
    <style>
      body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
      .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa; border-radius: 8px; }
      .header { background: linear-gradient(135deg, #01ff19, #0066ff); color: white; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px; }
      .header h1 { margin: 0; font-size: 28px; }
      .content { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
      .button { display: inline-block; background: #01ff19; color: black; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: bold; margin: 20px 0; }
      .footer { text-align: center; color: #999; font-size: 12px; padding-top: 20px; border-top: 1px solid #eee; }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="header">
        <h1>🪙 BITCHEST</h1>
        <p>Votre demande a été approuvée!</p>
      </div>

      <div class="content">
        <h2>Bonjour ${name}! 🎉</h2>
        <p>Bonne nouvelle! Votre demande d'inscription sur BitChest a été <strong style="color: #01ff19;">approuvée</strong>.</p>
        
        <p>L'équipe administrative crée actuellement votre compte utilisateur. Vous recevrez bientôt un nouvel email contenant vos identifiants de connexion.</p>

        <p>Restez à l'écoute! 📬</p>

        <p style="margin-top: 30px; color: #666; font-size: 14px;">
          Questions? Contactez-nous à support@bitchest.com
        </p>
      </div>

      <div class="footer">
        <p>© 2025 BitChest. Tous droits réservés.</p>
      </div>
    </div>
  </body>
</html>
    `;
  }

  generateRejectionTemplate(email, reason = "", firstName = "") {
    const name = firstName || email.split("@")[0];
    return `
<html>
  <head>
    <style>
      body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
      .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa; border-radius: 8px; }
      .header { background: linear-gradient(135deg, #ff6b6b, #ff4444); color: white; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 20px; }
      .header h1 { margin: 0; font-size: 28px; }
      .content { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
      .reason { background: #f0f0f0; padding: 15px; border-left: 4px solid #ff6b6b; margin: 20px 0; border-radius: 4px; }
      .footer { text-align: center; color: #999; font-size: 12px; padding-top: 20px; border-top: 1px solid #eee; }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="header">
        <h1>🪙 BITCHEST</h1>
        <p>Statut de votre demande</p>
      </div>

      <div class="content">
        <h2>Bonjour ${name}</h2>
        <p>Malheureusement, votre demande d'inscription sur BitChest a été <strong style="color: #ff6b6b;">rejetée</strong>.</p>
        
        ${
          reason
            ? `<div class="reason">
          <strong>Raison du rejet:</strong>
          <p>${reason}</p>
        </div>`
            : ""
        }

        <p>Si vous pensez qu'il y a une erreur, vous pouvez contacter notre équipe support pour plus d'informations.</p>

        <p style="margin-top: 30px; color: #666; font-size: 14px;">
          support@bitchest.com
        </p>
      </div>

      <div class="footer">
        <p>© 2025 BitChest. Tous droits réservés.</p>
      </div>
    </div>
  </body>
</html>
    `;
  }

  // Save to localStorage
  saveToLocalStorage() {
    localStorage.setItem("sentEmails", JSON.stringify(this.sentEmails));
  }
}

export default new EmailService();
