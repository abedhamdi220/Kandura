import React from 'react';
import { AlertCircle } from 'lucide-react';

export const FieldError = ({ error }) => {
  if (!error) return null;
  return (
    <p className="mt-1 text-sm text-red-500 flex items-center animate-in slide-in-from-top-1 fade-in">
      <AlertCircle className="w-3 h-3 ml-1 shrink-0" />
      {Array.isArray(error) ? error[0] : error}
    </p>
  );
};
