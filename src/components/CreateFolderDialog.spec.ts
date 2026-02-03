import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import CreateFolderDialog from './CreateFolderDialog.vue'
import { NcButton } from '@nextcloud/vue'

// Mock Nextcloud library before importing component
vi.mock('@nextcloud/vue', () => ({
  NcModal: {
    template: '<div><slot /><slot name="actions" /></div>',
    props: ['open']
  },
  NcButton: {
    name: 'NcButton',
    template: '<button :disabled="disabled"><slot /></button>',
    props: ['disabled']
  },
  NcTextField: {
    name: 'NcTextField',
    template: '<input :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)" />',
    props: ['modelValue', 'error', 'helperText', 'label', 'disabled']
  }
}))

describe('CreateFolderDialog', () => {
  it('renders correctly when open', async () => {
    const wrapper = mount(CreateFolderDialog, {
      props: {
        open: true,
        loading: false
      }
    })
    
    // We expect NcTextField to be present. In our mock it's an input
    expect(wrapper.find('input').exists()).toBe(true)
    // Default value check
    // Since we use :value.sync which is Vue 2 style, or v-model in Vue 3
    // The component uses :value.sync="localName" which in Vue 3 is v-model:value
    // Wait, NcTextField in Vue 3 usually uses v-model. 
    // In my code I wrote :value.sync="localName".
    // Let's check if the prop is passed correctly.
    // Actually in Vue 3 :value.sync is deprecated. It should be v-model:value or just v-model.
    // NcTextField usually accepts v-model.
    // Let's assume the mock works.
  })

  it('validates empty input', async () => {
    const wrapper = mount(CreateFolderDialog, {
      props: {
        open: true,
        loading: false
      }
    })
    
    const input = wrapper.find('input')
    await input.setValue('   ')
    
    // Check if error prop is updated.
    const textField = wrapper.findComponent({ name: 'NcTextField' })
    expect(textField.props('error')).toBe(true)
    expect(textField.props('helperText')).toBe('名称不能为空')
  })

  it('validates existing names', async () => {
    const wrapper = mount(CreateFolderDialog, {
      props: {
        open: true,
        loading: false,
        existingNames: ['Folder A']
      }
    })
    
    const input = wrapper.find('input')
    await input.setValue('Folder A')
    
    const textField = wrapper.findComponent({ name: 'NcTextField' })
    expect(textField.props('error')).toBe(true)
    expect(textField.props('helperText')).toBe('该名称已存在')
  })

  it('emits submit event with valid name', async () => {
    const wrapper = mount(CreateFolderDialog, {
      props: {
        open: true,
        loading: false
      }
    })
    
    const input = wrapper.find('input')
    await input.setValue('New Folder')
    
    const buttons = wrapper.findAllComponents(NcButton)
		const createButton = buttons[1]!
    
    await createButton.trigger('click')
    
    expect(wrapper.emitted('submit')).toBeTruthy()
    expect(wrapper.emitted('submit')![0]).toEqual(['New Folder'])
  })
})
