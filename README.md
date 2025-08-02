# AI Doctor Dashboard WordPress Plugin

A comprehensive WordPress plugin that provides an AI-powered medical consultation form using OpenAI's GPT models. This plugin allows patients to input their symptoms and receive AI-generated medical analysis for educational purposes.

## Features

- **AI-Powered Diagnosis**: Uses OpenAI's GPT-4 or GPT-3.5-turbo for medical analysis
- **Comprehensive Form**: Collects age, gender, symptoms, medical history, medications, and notes
- **Admin Settings**: Easy configuration through WordPress admin panel
- **Security**: Includes nonce verification and input sanitization
- **Responsive Design**: Modern, mobile-friendly interface
- **Medical Disclaimers**: Clear warnings about AI limitations
- **Shortcode Support**: Easy integration with any page or post

## Installation

1. **Upload the Plugin**:
   - Copy the `ai-doctor-dashboard` folder to your WordPress plugins directory (`/wp-content/plugins/`)
   - Or zip the folder and upload via WordPress admin panel

2. **Activate the Plugin**:
   - Go to WordPress Admin → Plugins
   - Find "AI Doctor Dashboard" and click "Activate"

3. **Configure Settings**:
   - Go to WordPress Admin → Settings → AI Doctor Dashboard
   - Enter your OpenAI API key
   - Choose your preferred AI model (GPT-4 or GPT-3.5-turbo)
   - Adjust temperature settings if needed

## Configuration

### OpenAI API Key
1. Get your API key from [OpenAI Platform](https://platform.openai.com/api-keys)
2. Go to Settings → AI Doctor Dashboard
3. Enter your API key in the "OpenAI API Key" field
4. Save changes

### AI Model Selection
- **GPT-4**: More accurate but slower and more expensive
- **GPT-3.5-turbo**: Faster and cheaper, good for basic analysis

### Temperature Setting
- **0.0**: Very deterministic responses
- **0.7**: Balanced creativity and consistency (default)
- **2.0**: Very creative responses

## Usage

### Shortcode
Use the shortcode `[ai_doctor_form]` on any page or post to display the AI Doctor consultation form.

### Example
```
[ai_doctor_form]
```

### Form Fields
- **Age** (required): Patient's age
- **Gender** (required): Patient's gender
- **Symptoms** (required): Detailed description of symptoms
- **Past Medical History**: Previous conditions, surgeries, etc.
- **Current Medications**: List of current medications
- **Additional Notes**: Any other relevant information

## Security Features

- **Nonce Verification**: Prevents CSRF attacks
- **Input Sanitization**: All user inputs are properly sanitized
- **Output Escaping**: All outputs are properly escaped
- **API Key Protection**: API key is stored securely in WordPress options

## Medical Disclaimer

This plugin includes automatic medical disclaimers in both the form and AI responses, emphasizing that:
- AI analysis is for educational purposes only
- It should not replace professional medical advice
- Users should always consult healthcare professionals

## File Structure

```
ai-doctor-dashboard/
├── ai-doctor-dashboard.php    # Main plugin file
├── assets/
│   └── style.css             # Plugin styles
└── README.md                 # This file
```

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- OpenAI API key
- Active internet connection for API calls

## Troubleshooting

### Common Issues

1. **"API Error" message**:
   - Check your OpenAI API key in settings
   - Ensure you have sufficient API credits
   - Verify internet connection

2. **Form not displaying**:
   - Make sure the plugin is activated
   - Check if the shortcode is correctly placed
   - Clear any caching plugins

3. **Styling issues**:
   - Check if your theme conflicts with plugin styles
   - Ensure CSS files are loading properly

### API Limits
- Monitor your OpenAI API usage
- Consider using GPT-3.5-turbo for cost efficiency
- Implement rate limiting if needed

## Support

For support or feature requests, please contact the plugin developer.

## Changelog

### Version 1.0
- Initial release
- AI-powered medical consultation form
- Admin settings panel
- Responsive design
- Security features

## License

This plugin is provided as-is for educational and development purposes.

---

**Important**: This plugin is for educational purposes only. Always consult qualified healthcare professionals for medical advice and treatment. 