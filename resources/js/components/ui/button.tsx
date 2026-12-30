import { Slot } from '@radix-ui/react-slot';
import { clsx } from 'clsx';
import type { ButtonHTMLAttributes } from 'react';
import { twMerge } from 'tailwind-merge';

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    asChild?: boolean;
    secondary?: boolean;
};

export function Button({ asChild = false, secondary = false, className, ...props }: ButtonProps) {
    const Component = asChild ? Slot : 'button';

    return (
        <Component
            data-slot="button"
            className={twMerge(clsx('button', secondary && 'button-secondary', className))}
            {...props}
        />
    );
}
