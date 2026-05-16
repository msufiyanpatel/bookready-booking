import { loadStripe } from '@stripe/stripe-js';

let stripePromise = null;
let cardElement = null;
let elements = null;

export function getStripe(publishableKey) {
	if (!publishableKey) {
		return Promise.resolve(null);
	}
	if (!stripePromise) {
		stripePromise = loadStripe(publishableKey);
	}
	return stripePromise;
}

export async function mountCardElement(publishableKey, containerEl) {
	unmountCard();
	const stripe = await getStripe(publishableKey);
	if (!stripe || !containerEl) {
		return null;
	}
	elements = stripe.elements();
	cardElement = elements.create('card', {
		style: {
			base: {
				fontSize: '16px',
				color: '#1e293b',
				'::placeholder': { color: '#94a3b8' },
			},
		},
	});
	cardElement.mount(containerEl);
	return { stripe, cardElement };
}

export function unmountCard() {
	if (cardElement) {
		try {
			cardElement.unmount();
		} catch (e) {
			/* ignore */
		}
		cardElement = null;
	}
	elements = null;
}

export async function confirmPayment(publishableKey, clientSecret) {
	const stripe = await getStripe(publishableKey);
	if (!stripe || !cardElement) {
		throw new Error('Payment form is not ready. Please wait a moment and try again.');
	}
	const result = await stripe.confirmCardPayment(clientSecret, {
		payment_method: { card: cardElement },
	});
	if (result.error) {
		throw new Error(result.error.message || 'Payment failed.');
	}
	return result.paymentIntent;
}
