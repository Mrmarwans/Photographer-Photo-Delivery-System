import * as React from 'react'

export interface LabelProps extends React.LabelHTMLAttributes<HTMLLabelElement> {}

const Label = React.forwardRef<HTMLLabelElement, LabelProps>(
  ({ className, ...props }, ref) => {
    return (
      <label
        ref={ref}
        className={className ? `field-label ${className}` : 'field-label'}
        style={{ display: 'block', fontSize: '14px', fontWeight: 500, margin: '16px 0 6px' }}
        {...props}
      />
    )
  }
)
Label.displayName = 'Label'

export { Label }
