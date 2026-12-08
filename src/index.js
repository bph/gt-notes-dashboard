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
		<section className="notesdashboard-app">
			<h1>{ __( 'Editor Notes Dashboard', 'notesdashboard' ) }</h1>
			<p>
				{ __(
					'Phase 0 scaffold. The real UI arrives in phase 3.',
					'notesdashboard'
				) }
			</p>
			<p>
				{ __( 'Reactions available:', 'notesdashboard' ) }{ ' ' }
				{ Object.values( REACTIONS )
					.map( ( r ) => r.char )
					.join( ' ' ) }
			</p>
		</section>
	);
}

const root = document.getElementById( 'notesdashboard-root' );
if ( root ) {
	createRoot( root ).render(
		<StrictMode>
			<NotesDashboardApp />
		</StrictMode>
	);
}
