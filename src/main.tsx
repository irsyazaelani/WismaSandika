import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { AppProvider } from './state/appContext';
import App from './App';
import './styles/tailwind.css';
import './styles/dashboard.css';
import './styles/login.css';
import './styles/wisma.css';

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <AppProvider>
      <App />
    </AppProvider>
  </StrictMode>
);
