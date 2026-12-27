/**
 * Collect the unique lock sources for a list of option names.
 *
 * @param {function(string): (string|undefined)} getOptionLock Getter for the lock source.
 * @param {string[]}                             names         The option names to check.
 *
 * @return {string[]} The unique lock sources.
 */
export const collectLockSources = ( getOptionLock, names ) => [
	...new Set(
		names.map( ( name ) => getOptionLock( name ) ).filter( Boolean )
	),
];
