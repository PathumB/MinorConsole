export default function InputError({ message, className = '', ...props }) {
    return message ? (
        <p
            {...props}
            className={'mt-1 text-sm font-medium text-red-600 ' + className}
        >
            {message}
        </p>
    ) : null;
}
