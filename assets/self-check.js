/**
 * Agent Ready Toolkit – self-check.
 *
 * Runs in the admin with fetch() as an anonymous visitor (credentials: 'omit')
 * and without the browser cache, so the server makes no loopback requests.
 */
( function () {
	'use strict';

	const config = window.artkSelfCheck;
	const button = document.getElementById( 'artk-run-check' );
	if ( ! config || ! button ) {
		return;
	}

	const box = button.closest( '.artk-self-check' );
	const table = box.querySelector( '.artk-results' );
	const tbody = table.querySelector( 'tbody' );
	const summary = box.querySelector( '.artk-summary' );
	const note = box.querySelector( '.artk-note' );
	const t = config.i18n;
	const s = config.settings;

	/** Replaces %s, %d and %1$d style placeholders in order. */
	const sprintf = ( format, ...args ) => {
		let i = 0;
		return String( format ).replace( /%(?:(\d+)\$)?[sd]/g, ( match, pos ) => {
			const value = pos ? args[ pos - 1 ] : args[ i++ ];
			return value === undefined ? match : String( value );
		} );
	};

	const request = ( url, accept ) =>
		fetch( url, {
			credentials: 'omit',
			cache: 'no-store',
			redirect: 'follow',
			headers: accept ? { Accept: accept } : {},
		} );

	const contentType = ( response ) => ( response.headers.get( 'content-type' ) || '' ).toLowerCase();

	const sha256 = async ( text ) => {
		if ( ! window.crypto || ! window.crypto.subtle ) {
			return null;
		}
		const data = new TextEncoder().encode( text );
		const hash = await window.crypto.subtle.digest( 'SHA-256', data );
		return Array.from( new Uint8Array( hash ) )
			.map( ( b ) => b.toString( 16 ).padStart( 2, '0' ) )
			.join( '' );
	};

	/** Splits robots.txt into groups: { agents: [], disallow: [] }. */
	const robotsGroups = ( body ) => {
		const groups = [];
		let group = null;
		let hasRules = false;
		body.replace( /\r\n?/g, '\n' ).split( '\n' ).forEach( ( raw ) => {
			const line = raw.trim();
			const agent = line.match( /^user-agent\s*:\s*(.+)$/i );
			if ( agent ) {
				if ( ! group || hasRules ) {
					group = { agents: [], disallow: [] };
					groups.push( group );
					hasRules = false;
				}
				group.agents.push( agent[ 1 ].trim() );
				return;
			}
			if ( ! group || '' === line || line.startsWith( '#' ) ) {
				if ( '' === line ) {
					group = null;
				}
				return;
			}
			hasRules = true;
			const disallow = line.match( /^disallow\s*:\s*(\S+)/i );
			if ( disallow ) {
				group.disallow.push( disallow[ 1 ] );
			}
		} );
		return groups;
	};

	/* ---------- Checks: each returns { status, text } ---------- */

	const checkRobots = async () => {
		if ( ! s.blogPublic ) {
			return { status: 'warn', text: t.robotsNoPublic };
		}
		const response = await request( config.urls.robots );
		if ( ! response.ok ) {
			return { status: 'fail', text: sprintf( t.httpStatus, response.status ) };
		}
		const body = await response.text();
		if ( ! /^\s*user-agent\s*:/im.test( body ) ) {
			return { status: 'fail', text: t.robotsNotText };
		}
		const groups = robotsGroups( body );
		const named = groups.filter( ( g ) => ! g.agents.includes( '*' ) );
		const missing = [];
		if ( s.robots ) {
			const star = groups.find( ( g ) => g.agents.includes( '*' ) );
			s.robotsPaths.forEach( ( path ) => {
				if ( ! star || ! star.disallow.includes( path ) ) {
					missing.push( 'User-agent: * → ' + path );
				}
			} );
			if ( s.copyBots ) {
				named.forEach( ( g ) => {
					s.robotsPaths.forEach( ( path ) => {
						if ( ! g.disallow.includes( path ) ) {
							missing.push( g.agents[ 0 ] + ' → ' + path );
						}
					} );
				} );
			}
		}
		if ( missing.length ) {
			const shown = missing.slice( 0, 5 ).join( ', ' ) + ( missing.length > 5 ? ' …' : '' );
			return { status: 'fail', text: sprintf( t.robotsMissing, shown ) };
		}
		return { status: 'pass', text: sprintf( t.robotsOk, named.length ) };
	};

	const checkLlms = async () => {
		const response = await request( config.urls.llms );
		if ( ! response.ok ) {
			return { status: 'fail', text: t.llmsMissing };
		}
		const body = ( await response.text() ).trim();
		const first = body.split( '\n' )[ 0 ].trim();
		if ( ! first.startsWith( '# ' ) || contentType( response ).includes( 'text/html' ) ) {
			return { status: 'warn', text: t.llmsBad };
		}
		return { status: 'pass', text: sprintf( t.llmsOk, first.slice( 0, 80 ) ) };
	};

	const checkSkills = async () => {
		const response = await request( config.urls.skillsIndex );
		if ( ! response.ok ) {
			return s.skills
				? { status: 'fail', text: sprintf( t.httpStatus, response.status ) }
				: { status: 'skip', text: t.skillsOff };
		}
		let index;
		try {
			index = await response.json();
		} catch ( e ) {
			index = null;
		}
		if ( ! index || ! Array.isArray( index.skills ) || ! index.skills.length ) {
			return { status: 'fail', text: t.skillsBadJson };
		}
		let digestChecked = true;
		for ( const skill of index.skills ) {
			const url = new URL( skill.url || '', config.urls.skillsIndex ).href;
			const md = await request( url );
			const text = md.ok ? await md.text() : '';
			if ( ! text.startsWith( '---' ) ) {
				return { status: 'fail', text: t.skillsBadMd };
			}
			const hash = await sha256( text );
			if ( null === hash ) {
				digestChecked = false;
			} else if ( skill.digest && skill.digest !== 'sha256:' + hash ) {
				return { status: 'fail', text: t.skillsBadDigest };
			}
		}
		return {
			status: digestChecked ? 'pass' : 'warn',
			text: sprintf( digestChecked ? t.skillsOk : t.skillsNoDigest, index.skills.length ),
		};
	};

	const checkMarkdown = async () => {
		const direct = await request( config.urls.frontMd );
		const directOk = direct.ok && contentType( direct ).includes( 'markdown' );

		const negotiated = await request( config.urls.home, 'text/markdown' );
		if ( negotiated.ok && contentType( negotiated ).includes( 'markdown' ) ) {
			return { status: 'pass', text: sprintf( t.mdOk, negotiated.url ) };
		}
		if ( directOk ) {
			return { status: s.negotiation ? 'fail' : 'warn', text: t.mdDirectOnly };
		}
		if ( ! s.markdown ) {
			return { status: 'skip', text: t.mdUnavailable };
		}
		return { status: 'fail', text: sprintf( t.mdMissing, config.urls.frontMd ) };
	};

	/**
	 * Collects every Organization node from JSON-LD. Nodes without a name are
	 * references (for example provider: { url }) and are not counted.
	 */
	const findOrganizations = ( value, found ) => {
		if ( Array.isArray( value ) ) {
			value.forEach( ( v ) => findOrganizations( v, found ) );
		} else if ( value && 'object' === typeof value ) {
			const types = [].concat( value[ '@type' ] || [] );
			if ( types.some( ( type ) => /Organization|LocalBusiness|Corporation|OnlineBusiness/.test( type ) ) && value.name ) {
				found.push( value );
			}
			Object.keys( value ).forEach( ( key ) => {
				if ( '@type' !== key ) {
					findOrganizations( value[ key ], found );
				}
			} );
		}
		return found;
	};

	const checkHome = async () => {
		const response = await request( config.urls.home, 'text/html' );
		if ( ! response.ok ) {
			return [ { status: 'fail', text: sprintf( t.httpStatus, response.status ) } ];
		}
		const results = [];
		const vary = ( response.headers.get( 'vary' ) || '' ).toLowerCase();
		const html = await response.text();
		const doc = new DOMParser().parseFromString( html, 'text/html' );
		const orgs = [];
		doc.querySelectorAll( 'script[type="application/ld+json"]' ).forEach( ( el ) => {
			try {
				findOrganizations( JSON.parse( el.textContent ), orgs );
			} catch ( e ) {
				// Ignore invalid JSON-LD blocks.
			}
		} );

		// Merge nodes that share an @id (for example a full node and a reference to it).
		const unique = new Map();
		orgs.forEach( ( org ) => {
			const key = org[ '@id' ] || JSON.stringify( org );
			unique.set( key, Object.assign( {}, unique.get( key ) || {}, org ) );
		} );
		const list = Array.from( unique.values() );

		// The site's own organization: its @id or url points at the front page.
		const home = new URL( config.urls.home );
		const isSiteOrg = ( org ) => [ org[ '@id' ], org.url ].some( ( value ) => {
			if ( 'string' !== typeof value ) {
				return false;
			}
			try {
				const url = new URL( value, home );
				return url.host === home.host && url.pathname.replace( /\/+$/, '' ) === home.pathname.replace( /\/+$/, '' );
			} catch ( e ) {
				return false;
			}
		} );
		const label = ( org ) => [].concat( org[ '@type' ] ).join( '/' ) + ' "' + ( org.name || org.url || '' ) + '"' + ( org[ '@id' ] ? ' (' + org[ '@id' ] + ')' : '' );

		const own = list.filter( isSiteOrg );
		const others = list.filter( ( org ) => ! isSiteOrg( org ) );
		const main = own.length ? own : list;

		if ( ! list.length ) {
			results.push( { status: s.org ? 'fail' : 'warn', text: t.orgMissing } );
		} else {
			const props = [ 'name', 'description', 'logo', 'address', 'contactPoint', 'email', 'telephone', 'vatID', 'sameAs' ].filter( ( p ) => main.some( ( o ) => o[ p ] ) );
			let text = sprintf( t.orgOk, props.join( ', ' ) );
			if ( own.length && others.length ) {
				text += '. ' + sprintf( t.orgOthers, others.length );
			}
			results.push( { status: 'pass', text } );
			if ( own.length > 1 || ( ! own.length && list.length > 1 ) ) {
				results.push( { status: 'warn', text: sprintf( t.orgDuplicate, main.length, main.map( label ).join( '; ' ) ) } );
			}
		}

		if ( s.negotiation && ! vary.includes( 'accept' ) ) {
			results.push( { status: 'warn', text: t.varyMissing, name: t.mdName } );
		}
		return results;
	};

	/* ---------- Runner ---------- */

	const addRow = ( name, result ) => {
		const row = document.createElement( 'tr' );
		const status = document.createElement( 'td' );
		const check = document.createElement( 'td' );
		const text = document.createElement( 'td' );
		status.className = 'artk-status-' + result.status;
		status.textContent = t[ result.status ] || result.status;
		check.textContent = result.name || name;
		text.textContent = result.text;
		row.append( status, check, text );
		tbody.appendChild( row );
	};

	const safe = async ( fn ) => {
		try {
			return await fn();
		} catch ( e ) {
			return { status: 'fail', text: sprintf( t.networkError, e.message ) };
		}
	};

	button.addEventListener( 'click', async () => {
		button.disabled = true;
		summary.textContent = t.running;
		tbody.textContent = '';
		table.hidden = false;
		note.hidden = false;
		note.textContent = t.note;

		const results = [];
		const run = async ( name, fn ) => {
			const result = await safe( fn );
			[].concat( result ).forEach( ( r ) => {
				addRow( name, r );
				results.push( r );
			} );
		};

		// One at a time, to be gentle on shared hosting.
		await run( t.robotsName, checkRobots );
		await run( t.llmsName, checkLlms );
		await run( t.skillsName, checkSkills );
		await run( t.mdName, checkMarkdown );
		await run( t.orgName, checkHome );

		const count = ( status ) => results.filter( ( r ) => r.status === status ).length;
		summary.textContent = sprintf( t.done, count( 'pass' ), count( 'warn' ), count( 'fail' ) );
		button.disabled = false;
	} );
}() );
