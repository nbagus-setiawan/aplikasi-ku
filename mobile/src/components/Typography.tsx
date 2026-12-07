import React from 'react';
import {
  Text as RNText,
  TextInput as RNTextInput,
  TextInputProps,
  TextProps,
} from 'react-native';

export const Text = React.forwardRef<
  React.ComponentRef<typeof RNText>,
  TextProps
>(function AppText({ maxFontSizeMultiplier = 1.0, ...props }, ref) {
  return (
    <RNText
      ref={ref}
      maxFontSizeMultiplier={maxFontSizeMultiplier}
      {...props}
    />
  );
});

export const TextInput = React.forwardRef<
  React.ComponentRef<typeof RNTextInput>,
  TextInputProps
>(function AppTextInput({ maxFontSizeMultiplier = 1.0, ...props }, ref) {
  return (
    <RNTextInput
      ref={ref}
      maxFontSizeMultiplier={maxFontSizeMultiplier}
      {...props}
    />
  );
});
