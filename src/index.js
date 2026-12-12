/**
 * Notes screen entry.
 *
 * Mounts the React dashboard into the container printed by
 * Admin_Screen::render(). See App.jsx for the top-level layout and routing.
 */

import { createRoot, StrictMode } from '@wordpress/element';
import App from './App.jsx';
import './style.scss';

const root = document.getElementById( 'gt-notes-dashboard-root' );
if ( root ) {
	createRoot( root ).render(
		<StrictMode>
			<App />
		</StrictMode>
	);
}
