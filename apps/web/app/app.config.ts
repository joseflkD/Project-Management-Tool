export default defineAppConfig({
  // Turn a feature on once its backend support exists.
  features: {
    socialLogin: false, // "Continue with Google / GitHub" buttons
    passwordReset: false, // "Forgot password?" link
  },
})
