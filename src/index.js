/**
 * Notes screen entry.
 *
 * Phase 3 builds the DataViews list + right panel / narrow-screen drawer.
 * This stub mounts a placeholder so the admin page renders during scaffold.
 */

import { createRoot, StrictMode } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { REACTIONS } from './reactions';
import './style.scss';

function NotesDashboardApp() {
	return (
		<section className="gt-notes-dashboard-app">
			<h1>{ __( 'GT Notes Dashboard', 'gt-notes-dashboard' ) }</h1>
			<p>
				{ __(
					'Phase 0 scaffold. The real UI arrives in phase 3.',
					'gt-notes-dashboard'
				) }
			</p>
			<p>
				{ __( 'Reactions available:', 'gt-notes-dashboard' ) }{ ' ' }
				{ Object.values( REACTIONS )
					.map( ( r ) => r.char )
					.join( ' ' ) }
			</p>
		</section>
	);
}

const root = document.getElementById( 'gt-notes-dashboard-root' );
if ( root ) {
	createRoot( root ).render(
		<StrictMode>
			<NotesDashboardApp />
		</StrictMode>
	);
}
